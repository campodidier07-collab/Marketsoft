<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login/login.php"); exit; }
if (!isset($_SESSION['carrito']) || empty($_SESSION['carrito'])) { header("Location: carrito.php"); exit; }

$descuentos = [];
$stmt = $pdo->query("SELECT * FROM descuentos WHERE valido = 1");
while ($row = $stmt->fetch()) $descuentos[$row['producto_id']] = $row;

$total_items = $total_precio = $total_descuento = 0;
$carrito_con_descuento = [];
foreach ($_SESSION['carrito'] as $item) {
    $precio = $item['precio'];
    $descuento_aplicado = 0;
    if (isset($descuentos[$item['id']])) {
        $descuento_aplicado = $precio * $descuentos[$item['id']]['valor'] / 100;
        $precio -= $descuento_aplicado;
    }
    $item['precio_final'] = $precio;
    $item['descuento_aplicado'] = $descuento_aplicado;
    $carrito_con_descuento[] = $item;
    $total_items += $item['cantidad'];
    $total_precio += $precio * $item['cantidad'];
    $total_descuento += $descuento_aplicado * $item['cantidad'];
}

$stmt = $pdo->prepare("SELECT direccion, telefono FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$usuario = $stmt->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $direccion   = trim($_POST['direccion'] ?? '');
    $telefono    = trim($_POST['telefono'] ?? '');
    $metodo_pago = $_POST['metodo_pago'] ?? '';
    if (empty($direccion)) $error = 'La dirección es obligatoria';
    elseif (empty($telefono)) $error = 'El teléfono es obligatorio';
    elseif (empty($metodo_pago)) $error = 'Debe seleccionar un método de pago';
    if (!$error) {
        try {
            $pdo->prepare("UPDATE usuarios SET direccion=?,telefono=? WHERE id=?")->execute([$direccion,$telefono,$_SESSION['user_id']]);
            $pdo->beginTransaction();
            foreach ($carrito_con_descuento as $item) {
                $s = $pdo->prepare("SELECT cantidad FROM productos WHERE id=?");
                $s->execute([$item['id']]);
                if ($s->fetchColumn() < $item['cantidad']) throw new Exception("Stock insuficiente: ".$item['nombre']);
            }
            $stmt = $pdo->prepare("INSERT INTO pedidos (usuario_id,fecha,total,direccion,telefono,metodo_pago,estado) VALUES (?,NOW(),?,?,?,?,'pendiente')");
            $stmt->execute([$_SESSION['user_id'],$total_precio,$direccion,$telefono,$metodo_pago]);
            $pedido_id = $pdo->lastInsertId();
            foreach ($carrito_con_descuento as $item) {
                $pdo->prepare("INSERT INTO pedido_productos (pedido_id,producto_id,cantidad,precio) VALUES (?,?,?,?)")->execute([$pedido_id,$item['id'],$item['cantidad'],$item['precio_final']]);
                $pdo->prepare("UPDATE productos SET cantidad=cantidad-? WHERE id=?")->execute([$item['cantidad'],$item['id']]);
            }
            $pdo->commit();
            $_SESSION['carrito'] = [];
            header("Location: confirmacion_pedido.php?id=".$pedido_id); exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | MARKETSOFT</title>
    <link rel="icon" type="image/svg+xml" href="img/favicon.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #f4f6fb; }
        .navbar { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); padding: 14px 0; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        .navbar-brand { font-size: 1.6rem; font-weight: 800; color: #fff !important; }
        .navbar-brand span { color: #e94560; }
        .nav-link { color: rgba(255,255,255,0.85) !important; font-weight: 500; }
        .nav-link:hover { color: #e94560 !important; }
        .cart-icon { position: relative; }
        .cart-count { position: absolute; top: -6px; right: -10px; background: #e94560; color: #fff; border-radius: 50%; width: 20px; height: 20px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .page-header { background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%); padding: 40px 0; color: #fff; }
        .page-header h1 { font-weight: 800; font-size: 2rem; }
        .steps { display: flex; gap: 0; margin-top: 20px; }
        .step { flex: 1; text-align: center; padding: 10px; font-size: 0.85rem; font-weight: 600; opacity: 0.5; }
        .step.active { opacity: 1; }
        .step-num { width: 32px; height: 32px; border-radius: 50%; background: rgba(255,255,255,0.2); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 4px; font-weight: 700; }
        .step.active .step-num { background: #e94560; }
        .form-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); padding: 32px; }
        .form-card h4 { font-weight: 700; color: #1a1a2e; margin-bottom: 24px; }
        .form-label { font-weight: 600; font-size: 0.9rem; color: #444; }
        .form-control, .form-select { border-radius: 10px; border: 1.5px solid #e0e0e0; padding: 12px 16px; font-size: 0.95rem; }
        .form-control:focus, .form-select:focus { border-color: #0f3460; box-shadow: 0 0 0 3px rgba(15,52,96,0.1); }
        .pay-method { border: 2px solid #e0e0e0; border-radius: 12px; padding: 16px; cursor: pointer; transition: all 0.2s; display: block; }
        .pay-method:hover, .pay-method.selected { border-color: #e94560; background: #fff0f3; }
        .pay-method input { display: none; }
        .summary-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: none; position: sticky; top: 90px; }
        .summary-card .card-header { background: linear-gradient(135deg, #1a1a2e, #0f3460); color: #fff; border-radius: 20px 20px 0 0 !important; font-weight: 700; padding: 18px 24px; border: none; }
        .checkout-item { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .checkout-item:last-child { border-bottom: none; }
        .checkout-item img { width: 56px; height: 56px; object-fit: cover; border-radius: 10px; }
        .btn-confirm { background: linear-gradient(135deg, #e94560, #c73652); color: #fff; border: none; border-radius: 12px; padding: 14px; font-weight: 700; font-size: 1rem; width: 100%; transition: opacity 0.2s; }
        .btn-confirm:hover { opacity: 0.88; color: #fff; }
        .footer { background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%); color: #fff; padding: 30px 0; margin-top: 60px; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-shopping-basket me-2"></i>MARKET<span>SOFT</span></a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-3">
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#productos">Productos</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item me-2">
                    <a class="nav-link cart-icon" href="carrito.php">
                        <i class="fas fa-shopping-cart fa-lg"></i>
                        <span class="cart-count"><?= $total_items ?></span>
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['user_name']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user-edit me-2"></i>Mi Perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a></li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-credit-card me-3"></i>Finalizar Compra</h1>
        <div class="steps">
            <div class="step"><div class="step-num"><i class="fas fa-check"></i></div><div>Carrito</div></div>
            <div class="step active"><div class="step-num">2</div><div>Pago</div></div>
            <div class="step"><div class="step-num">3</div><div>Confirmación</div></div>
        </div>
    </div>
</div>
<div class="container py-5">
    <?php if ($error): ?>
    <div class="alert alert-danger rounded-3 mb-4"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST">
                <div class="form-card mb-4">
                    <h4><i class="fas fa-map-marker-alt me-2" style="color:#e94560;"></i>Datos de Entrega</h4>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Dirección de Entrega *</label>
                            <textarea class="form-control" name="direccion" rows="3" required placeholder="Calle, número, ciudad..."><?= htmlspecialchars($_POST['direccion'] ?? $usuario['direccion'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Teléfono *</label>
                            <input type="tel" class="form-control" name="telefono" required placeholder="809-000-0000" value="<?= htmlspecialchars($_POST['telefono'] ?? $usuario['telefono'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="form-card mb-4">
                    <h4><i class="fas fa-wallet me-2" style="color:#e94560;"></i>Método de Pago</h4>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="pay-method <?= ($_POST['metodo_pago']??'')==='efectivo'?'selected':'' ?>" onclick="selectPay(this)">
                                <input type="radio" name="metodo_pago" value="efectivo" <?= ($_POST['metodo_pago']??'')==='efectivo'?'checked':'' ?>>
                                <div class="text-center">
                                    <i class="fas fa-money-bill-wave fa-2x mb-2" style="color:#27ae60;"></i>
                                    <div class="fw-bold">Efectivo</div>
                                    <small class="text-muted">Pago al recibir</small>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <label class="pay-method <?= ($_POST['metodo_pago']??'')==='tarjeta'?'selected':'' ?>" onclick="selectPay(this)">
                                <input type="radio" name="metodo_pago" value="tarjeta" <?= ($_POST['metodo_pago']??'')==='tarjeta'?'checked':'' ?>>
                                <div class="text-center">
                                    <i class="fas fa-credit-card fa-2x mb-2" style="color:#0f3460;"></i>
                                    <div class="fw-bold">Tarjeta</div>
                                    <small class="text-muted">Crédito / Débito</small>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <label class="pay-method <?= ($_POST['metodo_pago']??'')==='transferencia'?'selected':'' ?>" onclick="selectPay(this)">
                                <input type="radio" name="metodo_pago" value="transferencia" <?= ($_POST['metodo_pago']??'')==='transferencia'?'checked':'' ?>>
                                <div class="text-center">
                                    <i class="fas fa-university fa-2x mb-2" style="color:#e94560;"></i>
                                    <div class="fw-bold">Transferencia</div>
                                    <small class="text-muted">Bancaria</small>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-3">
                    <a href="carrito.php" class="btn flex-grow-1" style="background:#f4f6fb;color:#1a1a2e;border-radius:12px;font-weight:600;border:1px solid #e0e0e0;padding:14px;">
                        <i class="fas fa-arrow-left me-2"></i>Volver al Carrito
                    </a>
                    <button type="submit" class="btn-confirm flex-grow-1">
                        <i class="fas fa-check me-2"></i>Confirmar Pedido
                    </button>
                </div>
            </form>
        </div>
        <div class="col-lg-4">
            <div class="summary-card">
                <div class="card-header"><i class="fas fa-shopping-cart me-2"></i>Tu Pedido</div>
                <div class="card-body p-4">
                    <?php foreach ($carrito_con_descuento as $item): ?>
                    <div class="checkout-item">
                        <img src="<?= htmlspecialchars($item['imagen']) ?>" alt="<?= htmlspecialchars($item['nombre']) ?>">
                        <div class="flex-grow-1">
                            <div class="fw-bold small"><?= htmlspecialchars($item['nombre']) ?></div>
                            <small class="text-muted">x<?= $item['cantidad'] ?></small>
                        </div>
                        <div class="fw-bold" style="color:#0f3460;">$<?= number_format($item['precio_final'] * $item['cantidad'], 0, ',', '.') ?></div>
                    </div>
                    <?php endforeach; ?>
                    <hr>
                    <?php if ($total_descuento > 0): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-success small"><i class="fas fa-tag me-1"></i>Descuentos</span>
                        <span class="text-success small fw-bold">-$<?= number_format($total_descuento, 0, ',', '.') ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between">
                        <strong>Total</strong>
                        <strong style="color:#e94560;font-size:1.3rem;">$<?= number_format($total_precio, 0, ',', '.') ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<footer class="footer">
    <div class="container">
        <p class="text-center mb-0" style="color:rgba(255,255,255,0.5);font-size:0.85rem;">&copy; 2025 MARKETSOFT. Todos los derechos reservados.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function selectPay(el) {
    document.querySelectorAll('.pay-method').forEach(m => m.classList.remove('selected'));
    el.classList.add('selected');
    el.querySelector('input').checked = true;
}
</script>
</body>
</html>
