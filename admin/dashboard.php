<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login/login.php"); exit;
}

$totalProductos    = $pdo->query("SELECT COUNT(*) FROM productos WHERE activo=1")->fetchColumn();
$bajoStock         = $pdo->query("SELECT COUNT(*) FROM productos WHERE cantidad < 10 AND activo=1")->fetchColumn();
$descuentosActivos = $pdo->query("SELECT COUNT(*) FROM descuentos WHERE valido=1")->fetchColumn();
$pedidosPendientes = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado='pendiente'")->fetchColumn();
$ingresosTotales   = $pdo->query("SELECT IFNULL(SUM(total),0) FROM pedidos WHERE estado IN ('enviado','entregado','completado')")->fetchColumn();
$totalClientes     = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol='cliente'")->fetchColumn();

$ultimosPedidos = $pdo->query("
    SELECT p.id, u.nombre as usuario, p.fecha, p.total, p.estado
    FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY p.fecha DESC LIMIT 8
")->fetchAll();

$masVendidos = $pdo->query("
    SELECT pr.nombre, SUM(pp.cantidad) as total_vendidos
    FROM pedido_productos pp
    JOIN productos pr ON pp.producto_id = pr.id
    JOIN pedidos p ON pp.pedido_id = p.id
    WHERE p.estado IN ('enviado','entregado','completado')
    GROUP BY pr.id ORDER BY total_vendidos DESC LIMIT 5
")->fetchAll();

$stockBajo = $pdo->query("SELECT id, nombre, cantidad FROM productos WHERE cantidad < 10 AND activo=1 ORDER BY cantidad ASC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | MARKETSOFT Admin</title>
    <link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="page-title">Dashboard</div>
            <div class="page-subtitle">Bienvenido de vuelta, <?= htmlspecialchars($_SESSION['user_name']) ?></div>
        </div>
        <a href="../index.php" target="_blank" class="btn-secondary-admin">
            <i class="fas fa-external-link-alt me-2"></i>Ver Tienda
        </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card" style="background:linear-gradient(135deg,#0f3460,#16213e)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $totalProductos ?></div><div class="stat-label">Productos</div></div>
                    <i class="fas fa-box stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card" style="background:linear-gradient(135deg,#27ae60,#1e8449)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $totalClientes ?></div><div class="stat-label">Clientes</div></div>
                    <i class="fas fa-users stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $pedidosPendientes ?></div><div class="stat-label">Pendientes</div></div>
                    <i class="fas fa-clock stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card" style="background:linear-gradient(135deg,#e94560,#c73652)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $bajoStock ?></div><div class="stat-label">Bajo Stock</div></div>
                    <i class="fas fa-exclamation-triangle stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $descuentosActivos ?></div><div class="stat-label">Descuentos</div></div>
                    <i class="fas fa-tags stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card" style="background:linear-gradient(135deg,#0ea5e9,#0284c7)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value" style="font-size:1.3rem">$<?= number_format($ingresosTotales/1000,1)?>K</div><div class="stat-label">Ingresos</div></div>
                    <i class="fas fa-dollar-sign stat-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Últimos pedidos -->
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="card-header">
                    <i class="fas fa-shopping-bag header-icon"></i>Últimos Pedidos
                    <a href="finanzas.php" class="btn-secondary-admin ms-auto" style="padding:6px 14px;font-size:0.8rem;">Ver todos</a>
                </div>
                <div class="card-body p-0">
                    <table class="admin-table">
                        <thead><tr>
                            <th style="padding-left:24px;">#</th>
                            <th>Cliente</th>
                            <th>Fecha</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($ultimosPedidos as $p):
                            $cls = match($p['estado']) {
                                'pendiente'  => 'badge-pendiente',
                                'enviado'    => 'badge-enviado',
                                'entregado','completado' => 'badge-completado',
                                'cancelado'  => 'badge-cancelado',
                                default      => ''
                            };
                        ?>
                        <tr>
                            <td style="padding-left:24px;color:#aaa;">#<?= $p['id'] ?></td>
                            <td class="fw-600"><?= htmlspecialchars($p['usuario']) ?></td>
                            <td style="color:#aaa;"><?= date('d/m/Y', strtotime($p['fecha'])) ?></td>
                            <td class="fw-bold" style="color:#0f3460;">$<?= number_format($p['total'],0,',','.') ?></td>
                            <td><span class="status-badge <?= $cls ?>"><?= ucfirst($p['estado']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($ultimosPedidos)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Sin pedidos aún</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Columna derecha -->
        <div class="col-lg-4 d-flex flex-column gap-4">
            <!-- Más vendidos -->
            <div class="admin-card">
                <div class="card-header">
                    <i class="fas fa-fire" style="color:#f59e0b;"></i>Más Vendidos
                </div>
                <div class="card-body">
                    <?php if (empty($masVendidos)): ?>
                        <p class="text-muted text-center mb-0 small">Sin ventas aún</p>
                    <?php else: ?>
                        <?php $max = $masVendidos[0]['total_vendidos'] ?: 1; ?>
                        <?php foreach ($masVendidos as $prod): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small class="fw-600" style="color:#1a1a2e;"><?= htmlspecialchars($prod['nombre']) ?></small>
                                <small style="color:#e94560;font-weight:700;"><?= $prod['total_vendidos'] ?></small>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width:<?= round($prod['total_vendidos']/$max*100) ?>%;background:linear-gradient(90deg,#e94560,#0f3460);"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stock bajo -->
            <?php if (!empty($stockBajo)): ?>
            <div class="admin-card" style="border-left: 4px solid #f59e0b;">
                <div class="card-header" style="background:#fff8e1;color:#92400e;">
                    <i class="fas fa-exclamation-triangle" style="color:#f59e0b;"></i>Stock Bajo
                </div>
                <div class="card-body p-0">
                    <?php foreach ($stockBajo as $s): ?>
                    <div class="d-flex justify-content-between align-items-center px-4 py-3" style="border-bottom:1px solid #f8f8f8;">
                        <small class="fw-600"><?= htmlspecialchars($s['nombre']) ?></small>
                        <span class="status-badge badge-cancelado"><?= $s['cantidad'] ?> uds</span>
                    </div>
                    <?php endforeach; ?>
                    <div class="p-3">
                        <a href="gestion_inventario.php" class="btn-primary-admin w-100 text-center d-block" style="border-radius:10px;padding:10px;">
                            <i class="fas fa-boxes me-2"></i>Gestionar Stock
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Accesos rápidos -->
            <div class="admin-card">
                <div class="card-header">
                    <i class="fas fa-bolt header-icon"></i>Accesos Rápidos
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="gestion_inventario.php" class="btn-secondary-admin text-center"><i class="fas fa-plus me-2"></i>Agregar Producto</a>
                    <a href="descuentos.php" class="btn-secondary-admin text-center"><i class="fas fa-tag me-2"></i>Nuevo Descuento</a>
                    <a href="finanzas.php" class="btn-secondary-admin text-center"><i class="fas fa-chart-bar me-2"></i>Ver Finanzas</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
