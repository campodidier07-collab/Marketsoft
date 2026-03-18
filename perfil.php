<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login/login.php"); exit; }

$success = $error = '';
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$usuario = $stmt->fetch();
if (!$usuario) { header("Location: login/login.php"); exit; }

$es_admin = ($usuario['rol'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre']);
    $correo    = trim($_POST['correo']);
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $contrasena_actual  = $_POST['contrasena_actual'] ?? '';
    $nueva_contrasena   = $_POST['nueva_contrasena'] ?? '';
    $confirmar_contrasena = $_POST['confirmar_contrasena'] ?? '';

    if (empty($nombre) || empty($correo)) $error = 'Nombre y correo son obligatorios.';
    elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $error = 'Correo electrónico inválido.';
    else {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo=? AND id!=?");
        $stmt->execute([$correo, $_SESSION['user_id']]);
        if ($stmt->fetch()) $error = 'El correo ya está registrado por otro usuario.';
        else {
            if (!empty($nueva_contrasena)) {
                if (empty($contrasena_actual)) $error = 'Debe ingresar su contraseña actual.';
                elseif (!password_verify($contrasena_actual, $usuario['contrasena'])) $error = 'La contraseña actual es incorrecta.';
                elseif (strlen($nueva_contrasena) < 4) $error = 'La nueva contraseña debe tener al menos 4 caracteres.';
                elseif ($nueva_contrasena !== $confirmar_contrasena) $error = 'Las contraseñas no coinciden.';
                else {
                    $hash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE usuarios SET nombre=?,correo=?,telefono=?,direccion=?,contrasena=? WHERE id=?")->execute([$nombre,$correo,$telefono,$direccion,$hash,$_SESSION['user_id']]);
                    $success = 'Perfil actualizado correctamente.';
                }
            } else {
                $pdo->prepare("UPDATE usuarios SET nombre=?,correo=?,telefono=?,direccion=? WHERE id=?")->execute([$nombre,$correo,$telefono,$direccion,$_SESSION['user_id']]);
                $success = 'Perfil actualizado correctamente.';
            }
            if ($success) {
                $_SESSION['user_name'] = $nombre;
                $_SESSION['user_email'] = $correo;
                $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
                $stmt->execute([$_SESSION['user_id']]);
                $usuario = $stmt->fetch();
            }
        }
    }
}

if (!$es_admin) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_pedidos, SUM(CASE WHEN estado IN ('enviado','entregado','completado') THEN total ELSE 0 END) as total_gastado, MAX(fecha) as ultimo_pedido FROM pedidos WHERE usuario_id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats = $stmt->fetch();
    $stmt = $pdo->prepare("SELECT p.*, COUNT(pp.id) as total_productos FROM pedidos p LEFT JOIN pedido_productos pp ON p.id=pp.pedido_id WHERE p.usuario_id=? GROUP BY p.id ORDER BY p.fecha DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $ultimos_pedidos = $stmt->fetchAll();
} else {
    $total_clientes = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol='cliente'")->fetchColumn();
    $total_productos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    $total_pedidos_sistema = $pdo->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
    $total_ventas = $pdo->query("SELECT SUM(total) FROM pedidos WHERE estado IN ('enviado','entregado','completado')")->fetchColumn() ?? 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil | MARKETSOFT</title>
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
        .profile-header { background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%); padding: 50px 0; color: #fff; }
        .profile-header.admin { background: linear-gradient(135deg, #1a1a2e 0%, #e94560 100%); }
        .avatar { width: 80px; height: 80px; border-radius: 50%; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 2rem; border: 3px solid rgba(255,255,255,0.3); }
        .stat-card { background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card .icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .form-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); padding: 32px; }
        .form-card h5 { font-weight: 700; color: #1a1a2e; margin-bottom: 20px; }
        .form-label { font-weight: 600; font-size: 0.9rem; color: #444; }
        .form-control, .form-select { border-radius: 10px; border: 1.5px solid #e0e0e0; padding: 12px 16px; font-size: 0.95rem; }
        .form-control:focus { border-color: #0f3460; box-shadow: 0 0 0 3px rgba(15,52,96,0.1); }
        .section-divider { height: 3px; background: linear-gradient(90deg, #e94560, #0f3460); border-radius: 2px; margin: 20px 0; }
        .side-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; }
        .side-card .card-header { background: linear-gradient(135deg, #1a1a2e, #0f3460); color: #fff; font-weight: 700; padding: 18px 24px; border: none; }
        .side-card.admin-card .card-header { background: linear-gradient(135deg, #1a1a2e, #e94560); }
        .admin-link { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f0f0f0; text-decoration: none; color: #1a1a2e; transition: background 0.15s; }
        .admin-link:last-child { border-bottom: none; }
        .admin-link:hover { background: #fff0f3; color: #e94560; }
        .pedido-item { padding: 14px 20px; border-bottom: 1px solid #f0f0f0; }
        .pedido-item:last-child { border-bottom: none; }
        .btn-save { background: linear-gradient(135deg, #e94560, #c73652); color: #fff; border: none; border-radius: 12px; padding: 12px 32px; font-weight: 700; transition: opacity 0.2s; }
        .btn-save:hover { opacity: 0.88; color: #fff; }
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
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-3">
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                <?php if (!$es_admin): ?>
                <li class="nav-item"><a class="nav-link" href="carrito.php">Carrito</a></li>
                <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="admin/dashboard.php">Panel Admin</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (!$es_admin): ?>
                <li class="nav-item me-2">
                    <a class="nav-link cart-icon" href="carrito.php">
                        <i class="fas fa-shopping-cart fa-lg"></i>
                        <span class="cart-count">0</span>
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['user_name']) ?>
                        <?php if ($es_admin): ?><span class="badge bg-danger ms-1">Admin</span><?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user-edit me-2"></i>Mi Perfil</a></li>
                        <?php if ($es_admin): ?>
                        <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Panel Admin</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="profile-header <?= $es_admin ? 'admin' : '' ?>">
    <div class="container">
        <div class="d-flex align-items-center gap-4">
            <div class="avatar">
                <i class="fas <?= $es_admin ? 'fa-user-shield' : 'fa-user' ?>"></i>
            </div>
            <div>
                <h1 style="font-weight:800;font-size:2rem;margin-bottom:4px;"><?= htmlspecialchars($usuario['nombre']) ?></h1>
                <p style="opacity:0.75;margin-bottom:8px;"><?= htmlspecialchars($usuario['correo']) ?></p>
                <?php if ($es_admin): ?>
                <span class="badge px-3 py-2 rounded-pill" style="background:rgba(233,69,96,0.3);border:1px solid rgba(233,69,96,0.5);color:#fff;">
                    <i class="fas fa-shield-alt me-1"></i>Administrador
                </span>
                <?php else: ?>
                <span class="badge px-3 py-2 rounded-pill" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;">
                    <i class="fas fa-user me-1"></i>Cliente
                </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <?php if ($success): ?>
    <div class="alert alert-success rounded-3 mb-4 d-flex align-items-center gap-2">
        <i class="fas fa-check-circle fa-lg"></i><?= $success ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger rounded-3 mb-4 d-flex align-items-center gap-2">
        <i class="fas fa-exclamation-circle fa-lg"></i><?= $error ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="row g-3 mb-4">
        <?php if ($es_admin): ?>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#e3f2fd;"><i class="fas fa-users" style="color:#0f3460;"></i></div>
                    <div><div style="font-size:1.6rem;font-weight:800;color:#1a1a2e;"><?= $total_clientes ?></div><div class="text-muted small">Clientes</div></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#e8f5e9;"><i class="fas fa-box" style="color:#27ae60;"></i></div>
                    <div><div style="font-size:1.6rem;font-weight:800;color:#1a1a2e;"><?= $total_productos ?></div><div class="text-muted small">Productos</div></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#fff0f3;"><i class="fas fa-shopping-cart" style="color:#e94560;"></i></div>
                    <div><div style="font-size:1.6rem;font-weight:800;color:#1a1a2e;"><?= $total_pedidos_sistema ?></div><div class="text-muted small">Pedidos</div></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#fff8e1;"><i class="fas fa-dollar-sign" style="color:#f39c12;"></i></div>
                    <div><div style="font-size:1.3rem;font-weight:800;color:#1a1a2e;">$<?= number_format($total_ventas, 0, ',', '.') ?></div><div class="text-muted small">Ventas</div></div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#e3f2fd;"><i class="fas fa-shopping-bag" style="color:#0f3460;"></i></div>
                    <div><div style="font-size:1.6rem;font-weight:800;color:#1a1a2e;"><?= $stats['total_pedidos'] ?></div><div class="text-muted small">Pedidos</div></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#e8f5e9;"><i class="fas fa-dollar-sign" style="color:#27ae60;"></i></div>
                    <div><div style="font-size:1.3rem;font-weight:800;color:#1a1a2e;">$<?= number_format($stats['total_gastado']??0, 0, ',', '.') ?></div><div class="text-muted small">Gastado</div></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#fff0f3;"><i class="fas fa-chart-line" style="color:#e94560;"></i></div>
                    <div><div style="font-size:1.3rem;font-weight:800;color:#1a1a2e;">$<?= $stats['total_pedidos']>0 ? number_format(($stats['total_gastado']??0)/$stats['total_pedidos'],0,',','.') : '0' ?></div><div class="text-muted small">Promedio</div></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon" style="background:#fff8e1;"><i class="fas fa-calendar" style="color:#f39c12;"></i></div>
                    <div><div style="font-size:1rem;font-weight:800;color:#1a1a2e;"><?= $stats['ultimo_pedido'] ? date('d/m/Y', strtotime($stats['ultimo_pedido'])) : 'Sin pedidos' ?></div><div class="text-muted small">Último Pedido</div></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="form-card">
                <h5><i class="fas fa-user-edit me-2" style="color:#e94560;"></i>Información Personal</h5>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre completo *</label>
                            <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Correo electrónico *</label>
                            <input type="email" class="form-control" name="correo" value="<?= htmlspecialchars($usuario['correo']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" name="telefono" value="<?= htmlspecialchars($usuario['telefono']??'') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Dirección</label>
                            <textarea class="form-control" name="direccion" rows="2"><?= htmlspecialchars($usuario['direccion']??'') ?></textarea>
                        </div>
                    </div>
                    <div class="section-divider"></div>
                    <h5><i class="fas fa-lock me-2" style="color:#0f3460;"></i>Cambiar Contraseña</h5>
                    <p class="text-muted small mb-3">Deja en blanco si no quieres cambiar la contraseña</p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Contraseña actual</label>
                            <input type="password" class="form-control" name="contrasena_actual">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nueva contraseña</label>
                            <input type="password" class="form-control" name="nueva_contrasena" minlength="4">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Confirmar contraseña</label>
                            <input type="password" class="form-control" name="confirmar_contrasena" minlength="4">
                        </div>
                    </div>
                    <div class="d-flex gap-3 mt-4">
                        <?php if ($es_admin): ?>
                        <a href="admin/dashboard.php" class="btn" style="background:#f4f6fb;color:#1a1a2e;border-radius:12px;font-weight:600;border:1px solid #e0e0e0;padding:12px 24px;">
                            <i class="fas fa-tachometer-alt me-2"></i>Panel Admin
                        </a>
                        <?php else: ?>
                        <a href="index.php" class="btn" style="background:#f4f6fb;color:#1a1a2e;border-radius:12px;font-weight:600;border:1px solid #e0e0e0;padding:12px 24px;">
                            <i class="fas fa-arrow-left me-2"></i>Volver
                        </a>
                        <?php endif; ?>
                        <button type="submit" class="btn-save"><i class="fas fa-save me-2"></i>Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if ($es_admin): ?>
            <div class="side-card admin-card">
                <div class="card-header"><i class="fas fa-user-shield me-2"></i>Panel Administrativo</div>
                <div>
                    <a href="admin/dashboard.php" class="admin-link"><span><i class="fas fa-tachometer-alt me-2" style="color:#e94560;"></i>Dashboard</span><i class="fas fa-chevron-right text-muted"></i></a>
                    <a href="admin/gestion_inventario.php" class="admin-link"><span><i class="fas fa-box me-2" style="color:#0f3460;"></i>Inventario</span><i class="fas fa-chevron-right text-muted"></i></a>
                    <a href="admin/gestion_clientes.php" class="admin-link"><span><i class="fas fa-users me-2" style="color:#27ae60;"></i>Clientes</span><i class="fas fa-chevron-right text-muted"></i></a>
                    <a href="admin/finanzas.php" class="admin-link"><span><i class="fas fa-chart-line me-2" style="color:#f39c12;"></i>Finanzas</span><i class="fas fa-chevron-right text-muted"></i></a>
                    <a href="admin/descuentos.php" class="admin-link"><span><i class="fas fa-percent me-2" style="color:#e94560;"></i>Descuentos</span><i class="fas fa-chevron-right text-muted"></i></a>
                </div>
            </div>
            <?php else: ?>
            <div class="side-card">
                <div class="card-header"><i class="fas fa-history me-2"></i>Últimos Pedidos</div>
                <?php if (empty($ultimos_pedidos)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-box-open fa-3x mb-3" style="color:#e0e0e0;"></i>
                    <p>No tienes pedidos aún</p>
                    <a href="index.php" class="btn btn-sm" style="background:#e94560;color:#fff;border-radius:20px;">Ver Productos</a>
                </div>
                <?php else: ?>
                <?php foreach ($ultimos_pedidos as $pedido):
                    $badge = match($pedido['estado']) { 'pendiente'=>'warning','enviado'=>'info','entregado','completado'=>'success','cancelado'=>'danger',default=>'secondary' };
                ?>
                <div class="pedido-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold small">#<?= $pedido['id'] ?></div>
                            <small class="text-muted"><?= date('d/m/Y', strtotime($pedido['fecha'])) ?></small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold" style="color:#e94560;">$<?= number_format($pedido['total'], 0, ',', '.') ?></div>
                            <span class="badge bg-<?= $badge ?>"><?= ucfirst($pedido['estado']) ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="p-3 text-center">
                    <a href="carrito.php" class="btn btn-sm" style="background:#f4f6fb;color:#1a1a2e;border-radius:20px;border:1px solid #e0e0e0;font-weight:600;">
                        <i class="fas fa-eye me-1"></i>Ver Historial Completo
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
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
                    <li class="mb-2"><a href="carrito.php">Carrito</a></li>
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
