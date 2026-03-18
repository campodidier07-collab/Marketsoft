<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login/login.php"); exit; }
if (!isset($_SESSION['carrito'])) $_SESSION['carrito'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action'] ?? '';
    $producto_id = (int)($_POST['producto_id'] ?? 0);
    switch ($action) {
        case 'agregar':
            $cantidad = (int)($_POST['cantidad'] ?? 1);
            $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ? AND cantidad > 0");
            $stmt->execute([$producto_id]);
            $prod = $stmt->fetch();
            if ($prod) {
                if (isset($_SESSION['carrito'][$producto_id]))
                    $_SESSION['carrito'][$producto_id]['cantidad'] += $cantidad;
                else
                    $_SESSION['carrito'][$producto_id] = ['id'=>$prod['id'],'nombre'=>$prod['nombre'],'precio'=>$prod['precio'],'imagen'=>$prod['imagen'],'cantidad'=>$cantidad,'stock_disponible'=>$prod['cantidad']];
                if ($_SESSION['carrito'][$producto_id]['cantidad'] > $prod['cantidad'])
                    $_SESSION['carrito'][$producto_id]['cantidad'] = $prod['cantidad'];
            }
            break;
        case 'actualizar':
            $cantidad = (int)($_POST['cantidad'] ?? 1);
            if ($cantidad <= 0) unset($_SESSION['carrito'][$producto_id]);
            elseif (isset($_SESSION['carrito'][$producto_id])) $_SESSION['carrito'][$producto_id]['cantidad'] = $cantidad;
            break;
        case 'eliminar':
            unset($_SESSION['carrito'][$producto_id]);
            break;
        case 'limpiar':
            $_SESSION['carrito'] = [];
            break;
    }
    header("Location: carrito.php"); exit;
}

$descuentos = [];
$stmt = $pdo->query("SELECT * FROM descuentos WHERE valido = 1");
while ($row = $stmt->fetch()) $descuentos[$row['producto_id']] = $row;

$total_items = $total_precio = $total_descuento = 0;
$carrito_con_descuento = [];
foreach ($_SESSION['carrito'] as $item) {
    $precio = $item['precio'];
    $desc_aplicado = 0;
    if (isset($descuentos[$item['id']])) {
        $desc_aplicado = $precio * $descuentos[$item['id']]['valor'] / 100;
        $precio -= $desc_aplicado;
    }
    $item['precio_final'] = $precio;
    $item['descuento_aplicado'] = $desc_aplicado;
    $carrito_con_descuento[] = $item;
    $total_items   += $item['cantidad'];
    $total_precio  += $precio * $item['cantidad'];
    $total_descuento += $desc_aplicado * $item['cantidad'];
}

$historialPedidos = [];
$stmt = $pdo->prepare("SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY fecha DESC");
$stmt->execute([$_SESSION['user_id']]);
$historialPedidos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito | MARKETSOFT</title>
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
        .cart-item { background: #fff; border-radius: 16px; padding: 20px; margin-bottom: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.07); transition: box-shadow 0.2s; }
        .cart-item:hover { box-shadow: 0 8px 28px rgba(15,52,96,0.13); }
        .cart-item img { width: 80px; height: 80px; object-fit: cover; border-radius: 12px; }
        .qty-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #e0e0e0; background: #f4f6fb; font-weight: 700; cursor: pointer; transition: all 0.15s; }
        .qty-btn:hover { background: #e94560; color: #fff; border-color: #e94560; }
        .summary-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: none; position: sticky; top: 90px; }
        .summary-card .card-header { background: linear-gradient(135deg, #1a1a2e, #0f3460); color: #fff; border-radius: 20px 20px 0 0 !important; font-weight: 700; padding: 18px 24px; }
        .btn-checkout { background: linear-gradient(135deg, #e94560, #c73652); color: #fff; border: none; border-radius: 12px; padding: 14px; font-weight: 700; font-size: 1rem; width: 100%; transition: opacity 0.2s; }
        .btn-checkout:hover { opacity: 0.88; color: #fff; }
        .empty-cart { text-align: center; padding: 80px 20px; background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.07); }
        .footer { background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%); color: #fff; padding: 50px 0 24px; margin-top: 60px; }
        .footer h5 { font-weight: 700; }
        .footer a { color: rgba(255,255,255,0.75); text-decoration: none; }
        .footer a:hover { color: #e94560; }
        .footer-social a { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: rgba(255,255,255,0.1); color: #fff; margin-right: 8px; transition: background 0.2s; }
        .footer-social a:hover { background: #e94560; }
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
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="fas fa-shopping-cart me-3"></i>Mi Carrito</h1>
                <p class="mb-0" style="opacity:0.75;"><?= $total_items ?> producto(s) en tu carrito</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;border-radius:20px;border:1px solid rgba(255,255,255,0.3);" data-bs-toggle="modal" data-bs-target="#modalHistorial">
                    <i class="fas fa-history me-1"></i>Historial
                </button>
                <?php if (!empty($_SESSION['carrito'])): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="limpiar">
                    <button type="submit" class="btn btn-sm" style="background:rgba(233,69,96,0.3);color:#fff;border-radius:20px;border:1px solid rgba(233,69,96,0.5);" onclick="return confirm('¿Vaciar carrito?')">
                        <i class="fas fa-trash me-1"></i>Vaciar
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <?php if (empty($_SESSION['carrito'])): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart fa-4x mb-4" style="color:#e0e0e0;"></i>
                <h4 class="text-muted mb-2">Tu carrito está vacío</h4>
                <p class="text-muted mb-4">Agrega productos para comenzar tu compra</p>
                <a href="index.php" class="btn" style="background:linear-gradient(135deg,#e94560,#c73652);color:#fff;border-radius:30px;padding:12px 32px;font-weight:600;">
                    <i class="fas fa-arrow-left me-2"></i>Ver Productos
                </a>
            </div>
            <?php else: ?>
            <?php foreach ($carrito_con_descuento as $item): ?>
            <div class="cart-item">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <img src="<?= htmlspecialchars($item['imagen']) ?>" alt="<?= htmlspecialchars($item['nombre']) ?>">
                    <div class="flex-grow-1">
                        <h6 class="mb-1 fw-bold"><?= htmlspecialchars($item['nombre']) ?></h6>
                        <small class="text-muted">Stock disponible: <?= $item['stock_disponible'] ?></small>
                        <?php if ($item['descuento_aplicado'] > 0): ?>
                        <div><small class="text-success"><i class="fas fa-tag me-1"></i>Descuento aplicado</small></div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="qty-btn" onclick="cambiarCantidad(<?= $item['id'] ?>, -1)">−</button>
                        <span class="fw-bold px-2"><?= $item['cantidad'] ?></span>
                        <button class="qty-btn" onclick="cambiarCantidad(<?= $item['id'] ?>, 1)">+</button>
                    </div>
                    <div class="text-end" style="min-width:100px;">
                        <div class="fw-bold" style="color:#0f3460;font-size:1.1rem;">$<?= number_format($item['precio_final'] * $item['cantidad'], 0, ',', '.') ?></div>
                        <small class="text-muted">$<?= number_format($item['precio_final'], 0, ',', '.') ?> c/u</small>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="eliminar">
                        <input type="hidden" name="producto_id" value="<?= $item['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#fff0f3;color:#e94560;border:1px solid #ffd0d8;border-radius:10px;">
                            <i class="fas fa-times"></i>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="summary-card">
                <div class="card-header"><i class="fas fa-receipt me-2"></i>Resumen del Pedido</div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Subtotal (<?= $total_items ?> items)</span>
                        <span class="fw-600">$<?= number_format($total_precio + $total_descuento, 0, ',', '.') ?></span>
                    </div>
                    <?php if ($total_descuento > 0): ?>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-success"><i class="fas fa-tag me-1"></i>Descuentos</span>
                        <span class="text-success fw-600">-$<?= number_format($total_descuento, 0, ',', '.') ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted"><i class="fas fa-truck me-1"></i>Envío</span>
                        <span class="text-success fw-600">Gratis</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-4">
                        <strong style="font-size:1.1rem;">Total</strong>
                        <strong style="font-size:1.4rem;color:#e94560;">$<?= number_format($total_precio, 0, ',', '.') ?></strong>
                    </div>
                    <?php if (!empty($_SESSION['carrito'])): ?>
                    <a href="checkout.php" class="btn-checkout mb-3 d-block text-center text-decoration-none">
                        <i class="fas fa-credit-card me-2"></i>Proceder al Pago
                    </a>
                    <?php endif; ?>
                    <a href="index.php" class="btn w-100" style="background:#f4f6fb;color:#1a1a2e;border-radius:12px;font-weight:600;border:1px solid #e0e0e0;">
                        <i class="fas fa-arrow-left me-2"></i>Seguir Comprando
                    </a>
                    <div class="mt-4 p-3 rounded-3" style="background:#f4f6fb;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fas fa-shield-alt" style="color:#27ae60;"></i>
                            <small class="fw-600">Pago 100% seguro</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-truck" style="color:#0f3460;"></i>
                            <small class="fw-600">Envío gratis en todos los pedidos</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Historial -->
<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:20px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#1a1a2e,#0f3460);border-radius:20px 20px 0 0;">
                <h5 class="modal-title text-white fw-bold"><i class="fas fa-history me-2"></i>Historial de Pedidos</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <?php if (empty($historialPedidos)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-box-open fa-3x mb-3" style="color:#e0e0e0;"></i>
                    <p>No tienes pedidos aún</p>
                </div>
                <?php else: ?>
                <div class="accordion" id="accordionPedidos">
                    <?php foreach ($historialPedidos as $i => $pedido):
                        $badge = match($pedido['estado']) { 'completado','entregado'=>'success','pendiente'=>'warning','cancelado'=>'danger',default=>'secondary' };
                    ?>
                    <div class="accordion-item border-0 mb-2" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.07);">
                        <h2 class="accordion-header">
                            <button class="accordion-button <?= $i>0?'collapsed':'' ?> fw-600" type="button" data-bs-toggle="collapse" data-bs-target="#col<?= $pedido['id'] ?>">
                                <span class="me-3 text-muted">#<?= $pedido['id'] ?></span>
                                <span class="me-3 text-muted"><?= date('d/m/Y', strtotime($pedido['fecha'])) ?></span>
                                <span class="badge bg-<?= $badge ?> me-3"><?= ucfirst($pedido['estado']) ?></span>
                                <strong style="color:#e94560;">$<?= number_format($pedido['total'],0,',','.') ?></strong>
                            </button>
                        </h2>
                        <div id="col<?= $pedido['id'] ?>" class="accordion-collapse collapse <?= $i===0?'show':'' ?>" data-bs-parent="#accordionPedidos">
                            <div class="accordion-body">
                                <p class="mb-1"><strong>Dirección:</strong> <?= htmlspecialchars($pedido['direccion']??'-') ?></p>
                                <p class="mb-2"><strong>Método de pago:</strong> <?= ucfirst($pedido['metodo_pago']??'-') ?></p>
                                <?php
                                $sp = $pdo->prepare("SELECT pp.*, pr.nombre, pr.imagen FROM pedido_productos pp JOIN productos pr ON pp.producto_id=pr.id WHERE pp.pedido_id=?");
                                $sp->execute([$pedido['id']]);
                                foreach ($sp->fetchAll() as $prod):
                                ?>
                                <div class="d-flex align-items-center gap-2 mb-2 p-2 rounded-3" style="background:#f4f6fb;">
                                    <img src="<?= htmlspecialchars($prod['imagen']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:8px;">
                                    <span class="flex-grow-1 fw-500"><?= htmlspecialchars($prod['nombre']) ?> <span class="text-muted">x<?= $prod['cantidad'] ?></span></span>
                                    <span class="fw-bold" style="color:#0f3460;">$<?= number_format($prod['precio'],0,',','.') ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h5><i class="fas fa-shopping-basket me-2"></i>MARKET<span style="color:#e94560;">SOFT</span></h5>
                <p style="color:rgba(255,255,255,0.7);">Tu supermercado online de confianza.</p>
                <div class="footer-social mt-3">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <div class="col-md-4">
                <h5>Navegación</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php">Inicio</a></li>
                    <li class="mb-2"><a href="index.php#productos">Productos</a></li>
                    <li class="mb-2"><a href="perfil.php">Mi Perfil</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h5>Contacto</h5>
                <ul class="list-unstyled" style="color:rgba(255,255,255,0.7);">
                    <li class="mb-2"><i class="fas fa-phone me-2" style="color:#e94560;"></i>(123) 456-7890</li>
                    <li class="mb-2"><i class="fas fa-envelope me-2" style="color:#e94560;"></i>info@marketsoft.com</li>
                </ul>
            </div>
        </div>
        <hr style="border-color:rgba(255,255,255,0.15);" class="my-4">
        <p class="text-center mb-0" style="color:rgba(255,255,255,0.5);font-size:0.85rem;">&copy; 2025 MARKETSOFT. Todos los derechos reservados.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cambiarCantidad(id, cambio) {
    const items = document.querySelectorAll('.cart-item');
    let cantidadActual = 1;
    items.forEach(item => {
        const btns = item.querySelectorAll('.qty-btn');
        if (btns.length && btns[0].getAttribute('onclick').includes('(' + id + ',')) {
            cantidadActual = parseInt(item.querySelector('.qty-btn + span').textContent) || 1;
        }
    });
    const nueva = Math.max(1, cantidadActual + cambio);
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `<input type="hidden" name="action" value="actualizar"><input type="hidden" name="producto_id" value="${id}"><input type="hidden" name="cantidad" value="${nueva}">`;
    document.body.appendChild(form);
    form.submit();
}
</script>
</body>
</html>
