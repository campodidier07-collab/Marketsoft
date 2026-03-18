<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login/login.php"); exit; }
if (!isset($_GET['id'])) { header("Location: index.php"); exit; }

$pedido_id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT p.*, u.nombre as usuario_nombre, u.correo as usuario_email FROM pedidos p JOIN usuarios u ON p.usuario_id=u.id WHERE p.id=? AND p.usuario_id=?");
$stmt->execute([$pedido_id, $_SESSION['user_id']]);
$pedido = $stmt->fetch();
if (!$pedido) { header("Location: index.php"); exit; }

$stmt = $pdo->prepare("SELECT pp.*, pr.nombre, pr.imagen, pr.precio as precio_original FROM pedido_productos pp JOIN productos pr ON pp.producto_id=pr.id WHERE pp.pedido_id=?");
$stmt->execute([$pedido_id]);
$productos_pedido = $stmt->fetchAll();

$total_descuento = 0;
foreach ($productos_pedido as &$prod) {
    $prod['descuento_unitario'] = max(0, $prod['precio_original'] - $prod['precio']);
    $total_descuento += $prod['descuento_unitario'] * $prod['cantidad'];
}
unset($prod);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido Confirmado | MARKETSOFT</title>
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
        .success-banner { background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%); padding: 60px 0; text-align: center; color: #fff; }
        .success-icon { width: 100px; height: 100px; background: rgba(39,174,96,0.2); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px; animation: bounceIn 0.8s ease; }
        @keyframes bounceIn { 0%{transform:scale(0.3);opacity:0} 50%{transform:scale(1.1)} 100%{transform:scale(1);opacity:1} }
        .info-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); padding: 28px; margin-bottom: 20px; }
        .info-card h5 { font-weight: 700; color: #1a1a2e; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 2px solid #f0f0f0; }
        .detail-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f8f8f8; }
        .detail-row:last-child { border-bottom: none; }
        .order-item { display: flex; align-items: center; gap: 14px; padding: 14px 0; border-bottom: 1px solid #f0f0f0; }
        .order-item:last-child { border-bottom: none; }
        .order-item img { width: 64px; height: 64px; object-fit: cover; border-radius: 12px; }
        .step-card { text-align: center; padding: 24px 16px; background: #fff; border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.07); }
        .step-icon { width: 60px; height: 60px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px; font-size: 1.4rem; }
        .footer { background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%); color: #fff; padding: 40px 0 24px; margin-top: 60px; }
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
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto ms-3">
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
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

<div class="success-banner">
    <div class="container">
        <div class="success-icon">
            <i class="fas fa-check fa-2x" style="color:#27ae60;"></i>
        </div>
        <h1 style="font-weight:800;font-size:2.2rem;">¡Pedido Confirmado!</h1>
        <p style="opacity:0.8;font-size:1.1rem;">Tu pedido <strong>#<?= $pedido_id ?></strong> ha sido procesado exitosamente</p>
        <div class="d-inline-block mt-2 px-4 py-2 rounded-pill" style="background:rgba(39,174,96,0.2);border:1px solid rgba(39,174,96,0.4);">
            <i class="fas fa-clock me-2" style="color:#2ecc71;"></i>
            <span style="color:#2ecc71;font-weight:600;">Pendiente de preparación</span>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="info-card">
                <h5><i class="fas fa-info-circle me-2" style="color:#e94560;"></i>Detalles del Pedido</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="text-muted small mb-1">CLIENTE</p>
                        <p class="fw-bold mb-3"><?= htmlspecialchars($pedido['usuario_nombre']) ?></p>
                        <p class="text-muted small mb-1">CORREO</p>
                        <p class="fw-bold mb-3"><?= htmlspecialchars($pedido['usuario_email']) ?></p>
                        <p class="text-muted small mb-1">TELÉFONO</p>
                        <p class="fw-bold mb-3"><?= htmlspecialchars($pedido['telefono']) ?></p>
                        <p class="text-muted small mb-1">DIRECCIÓN</p>
                        <p class="fw-bold"><?= htmlspecialchars($pedido['direccion']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted small mb-1">NÚMERO DE PEDIDO</p>
                        <p class="fw-bold mb-3">#<?= $pedido_id ?></p>
                        <p class="text-muted small mb-1">FECHA</p>
                        <p class="fw-bold mb-3"><?= date('d/m/Y H:i', strtotime($pedido['fecha'])) ?></p>
                        <p class="text-muted small mb-1">MÉTODO DE PAGO</p>
                        <p class="fw-bold mb-3"><?= ucfirst($pedido['metodo_pago']) ?></p>
                        <p class="text-muted small mb-1">ESTADO</p>
                        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><?= ucfirst($pedido['estado']) ?></span>
                    </div>
                </div>
            </div>

            <div class="info-card">
                <h5><i class="fas fa-shopping-bag me-2" style="color:#e94560;"></i>Productos del Pedido</h5>
                <?php foreach ($productos_pedido as $prod): ?>
                <div class="order-item">
                    <img src="<?= htmlspecialchars($prod['imagen']) ?>" alt="<?= htmlspecialchars($prod['nombre']) ?>">
                    <div class="flex-grow-1">
                        <div class="fw-bold"><?= htmlspecialchars($prod['nombre']) ?></div>
                        <small class="text-muted">Cantidad: <?= $prod['cantidad'] ?></small>
                        <?php if ($prod['descuento_unitario'] > 0): ?>
                        <div><small class="text-success"><i class="fas fa-tag me-1"></i>Descuento aplicado</small></div>
                        <?php endif; ?>
                    </div>
                    <div class="text-end">
                        <?php if ($prod['descuento_unitario'] > 0): ?>
                        <div class="text-muted text-decoration-line-through small">$<?= number_format($prod['precio_original'], 0, ',', '.') ?></div>
                        <?php endif; ?>
                        <div class="fw-bold" style="color:#0f3460;">$<?= number_format($prod['precio'] * $prod['cantidad'], 0, ',', '.') ?></div>
                        <small class="text-muted">$<?= number_format($prod['precio'], 0, ',', '.') ?> c/u</small>
                    </div>
                </div>
                <?php endforeach; ?>
                <hr>
                <?php if ($total_descuento > 0): ?>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-success"><i class="fas fa-tag me-1"></i>Descuento total</span>
                    <span class="text-success fw-bold">-$<?= number_format($total_descuento, 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between">
                    <strong style="font-size:1.1rem;">Total Pagado</strong>
                    <strong style="font-size:1.4rem;color:#e94560;">$<?= number_format($pedido['total'], 0, ',', '.') ?></strong>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="info-card">
                <h5><i class="fas fa-route me-2" style="color:#e94560;"></i>Próximos Pasos</h5>
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <div class="step-icon" style="background:#e8f5e9;min-width:48px;height:48px;font-size:1.1rem;">
                            <i class="fas fa-phone" style="color:#27ae60;"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Confirmación</div>
                            <small class="text-muted">Recibirás una llamada para confirmar tu pedido</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <div class="step-icon" style="background:#e3f2fd;min-width:48px;height:48px;font-size:1.1rem;">
                            <i class="fas fa-box" style="color:#0f3460;"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Preparación</div>
                            <small class="text-muted">Tu pedido será preparado y empacado</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <div class="step-icon" style="background:#fff0f3;min-width:48px;height:48px;font-size:1.1rem;">
                            <i class="fas fa-truck" style="color:#e94560;"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Entrega</div>
                            <small class="text-muted">Entrega en la dirección especificada en 24h</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column gap-3">
                <a href="index.php" class="btn" style="background:linear-gradient(135deg,#e94560,#c73652);color:#fff;border-radius:12px;padding:14px;font-weight:700;text-align:center;">
                    <i class="fas fa-home me-2"></i>Volver al Inicio
                </a>
                <a href="carrito.php" class="btn" style="background:#f4f6fb;color:#1a1a2e;border-radius:12px;padding:14px;font-weight:600;border:1px solid #e0e0e0;text-align:center;">
                    <i class="fas fa-shopping-cart me-2"></i>Hacer Otro Pedido
                </a>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h5 style="font-weight:700;"><i class="fas fa-shopping-basket me-2"></i>MARKET<span style="color:#e94560;">SOFT</span></h5>
                <p style="color:rgba(255,255,255,0.7);">Tu supermercado online de confianza.</p>
                <div class="footer-social mt-3">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <div class="col-md-4">
                <h5 style="font-weight:700;">Navegación</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php">Inicio</a></li>
                    <li class="mb-2"><a href="index.php#productos">Productos</a></li>
                    <li class="mb-2"><a href="perfil.php">Mi Perfil</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h5 style="font-weight:700;">Contacto</h5>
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
</body>
</html>
