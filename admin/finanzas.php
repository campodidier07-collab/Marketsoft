<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login/login.php"); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pedido_id = (int)($_POST['pedido_id'] ?? 0);
    $mapa = ['marcar_entregado'=>'entregado','marcar_completado'=>'completado','cancelar_pedido'=>'cancelado'];
    if (isset($mapa[$action])) {
        $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE id=? AND estado='pendiente'");
        $stmt->execute([$pedido_id]);
        if ($stmt->fetch()) $pdo->prepare("UPDATE pedidos SET estado=? WHERE id=?")->execute([$mapa[$action],$pedido_id]);
    } elseif ($action === 'eliminar_pedido') {
        $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE id=? AND estado='cancelado'");
        $stmt->execute([$pedido_id]);
        if ($stmt->fetch()) {
            $pdo->prepare("DELETE FROM pedido_productos WHERE pedido_id=?")->execute([$pedido_id]);
            $pdo->prepare("DELETE FROM pedidos WHERE id=?")->execute([$pedido_id]);
        }
    }
    header("Location: finanzas.php"); exit;
}

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin    = $_GET['fecha_fin']    ?? date('Y-m-d');

$ingresosTotales    = $pdo->query("SELECT IFNULL(SUM(total),0) FROM pedidos WHERE estado IN ('enviado','entregado','completado')")->fetchColumn();
$pedidosCompletados = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado IN ('enviado','entregado','completado')")->fetchColumn();
$pedidosPendientes  = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado='pendiente'")->fetchColumn();
$pedidosCancelados  = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado='cancelado'")->fetchColumn();

$ingresosMes = $pdo->query("SELECT DATE_FORMAT(fecha,'%Y-%m') as mes, SUM(total) as ingresos FROM pedidos WHERE estado IN ('enviado','entregado','completado') GROUP BY mes ORDER BY mes DESC LIMIT 6")->fetchAll();

$ultimosPedidos = $pdo->query("SELECT p.id, u.nombre as usuario, p.fecha, p.total, p.estado, p.direccion, p.telefono FROM pedidos p JOIN usuarios u ON p.usuario_id=u.id ORDER BY p.fecha DESC LIMIT 15")->fetchAll();

$utilidades = $pdo->query("SELECT pr.id, pr.nombre, pr.costo, pr.precio, IFNULL(SUM(pp.cantidad),0) as vendidos, IFNULL(SUM(pp.cantidad*(pr.precio-pr.costo)),0) as utilidad, IF(pr.precio>0,ROUND((pr.precio-pr.costo)/pr.precio*100,2),0) as margen FROM productos pr LEFT JOIN pedido_productos pp ON pp.producto_id=pr.id LEFT JOIN pedidos p ON pp.pedido_id=p.id AND p.estado IN ('enviado','entregado','completado') GROUP BY pr.id ORDER BY utilidad DESC")->fetchAll();

$historico = $pdo->prepare("SELECT DATE(fecha) as dia, SUM(total) as ingresos FROM pedidos WHERE estado IN ('enviado','entregado','completado') AND fecha BETWEEN ? AND ? GROUP BY dia ORDER BY dia ASC");
$historico->execute([$fecha_inicio, $fecha_fin]);
$historial = $historico->fetchAll();

$stock_bajo = $pdo->query("SELECT nombre, cantidad FROM productos WHERE cantidad < 5 ORDER BY cantidad ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finanzas | MARKETSOFT Admin</title>
    <link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="page-title">Gestión Financiera</div>
            <div class="page-subtitle">Resumen de ingresos y pedidos</div>
        </div>
    </div>

    <?php if (!empty($stock_bajo)): ?>
    <div class="alert alert-warning mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Stock bajo:</strong>
        <?php foreach ($stock_bajo as $i => $p): ?>
            <?= htmlspecialchars($p['nombre']) ?> (<?= $p['cantidad'] ?>)<?= $i < count($stock_bajo)-1 ? ', ' : '' ?>
        <?php endforeach; ?>
        <a href="gestion_inventario.php" class="ms-2" style="color:inherit;font-weight:700;">Ver inventario →</a>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#27ae60,#1e8449)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value" style="font-size:1.4rem;">$<?= number_format($ingresosTotales/1000,1) ?>K</div><div class="stat-label">Ingresos Totales</div></div>
                    <i class="fas fa-dollar-sign stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#0f3460,#16213e)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $pedidosCompletados ?></div><div class="stat-label">Completados</div></div>
                    <i class="fas fa-check-circle stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $pedidosPendientes ?></div><div class="stat-label">Pendientes</div></div>
                    <i class="fas fa-clock stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#e94560,#c73652)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $pedidosCancelados ?></div><div class="stat-label">Cancelados</div></div>
                    <i class="fas fa-times-circle stat-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="finTabs">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabResumen">Resumen</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUtilidades">Utilidades</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabHistorico">Histórico</button></li>
    </ul>

    <div class="tab-content">
        <!-- RESUMEN -->
        <div class="tab-pane fade show active" id="tabResumen">
            <div class="row g-4 mb-4">
                <div class="col-md-5">
                    <div class="admin-card h-100">
                        <div class="card-header"><i class="fas fa-chart-bar header-icon"></i>Ingresos por Mes</div>
                        <div class="card-body p-0">
                            <table class="admin-table">
                                <thead><tr><th style="padding-left:24px;">Mes</th><th>Ingresos</th></tr></thead>
                                <tbody>
                                <?php foreach (array_reverse($ingresosMes) as $mes): ?>
                                <tr>
                                    <td style="padding-left:24px;"><?= $mes['mes'] ?></td>
                                    <td class="fw-bold" style="color:#27ae60;">$<?= number_format($mes['ingresos'],0,',','.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($ingresosMes)): ?>
                                <tr><td colspan="2" class="text-center text-muted py-4">Sin datos</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="admin-card h-100">
                        <div class="card-header"><i class="fas fa-shopping-bag header-icon"></i>Últimos Pedidos</div>
                        <div class="card-body p-0">
                            <table class="admin-table">
                                <thead><tr>
                                    <th style="padding-left:24px;">#</th>
                                    <th>Cliente</th><th>Fecha</th><th>Total</th>
                                    <th>Estado</th><th class="text-center">Acciones</th>
                                </tr></thead>
                                <tbody>
                                <?php foreach ($ultimosPedidos as $p):
                                    $cls = match($p['estado']) { 'pendiente'=>'badge-pendiente','enviado'=>'badge-enviado','entregado','completado'=>'badge-completado','cancelado'=>'badge-cancelado',default=>'' };
                                ?>
                                <tr>
                                    <td style="padding-left:24px;color:#aaa;">#<?= $p['id'] ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($p['usuario']) ?></td>
                                    <td style="color:#aaa;"><?= date('d/m/Y', strtotime($p['fecha'])) ?></td>
                                    <td class="fw-bold" style="color:#0f3460;">$<?= number_format($p['total'],0,',','.') ?></td>
                                    <td><span class="status-badge <?= $cls ?>"><?= ucfirst($p['estado']) ?></span></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                        <button class="btn-icon btn-icon-view" data-bs-toggle="modal" data-bs-target="#modalPedido<?= $p['id'] ?>"><i class="fas fa-eye"></i></button>
                                        <?php if ($p['estado']==='pendiente'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="pedido_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="action" value="marcar_entregado">
                                            <button type="submit" class="btn-icon btn-icon-success" title="Marcar entregado" onclick="return confirm('¿Marcar como entregado?')"><i class="fas fa-check"></i></button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="pedido_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="action" value="cancelar_pedido">
                                            <button type="submit" class="btn-icon btn-icon-delete" title="Cancelar" onclick="return confirm('¿Cancelar pedido?')"><i class="fas fa-times"></i></button>
                                        </form>
                                        <?php elseif ($p['estado']==='cancelado'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="pedido_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="action" value="eliminar_pedido">
                                            <button type="submit" class="btn-icon btn-icon-delete" title="Eliminar" onclick="return confirm('¿Eliminar pedido?')"><i class="fas fa-trash"></i></button>
                                        </form>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($ultimosPedidos)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Sin pedidos</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- UTILIDADES -->
        <div class="tab-pane fade" id="tabUtilidades">
            <div class="admin-card">
                <div class="card-header"><i class="fas fa-balance-scale header-icon"></i>Utilidades y Márgenes por Producto</div>
                <div class="card-body p-0">
                    <table class="admin-table">
                        <thead><tr>
                            <th style="padding-left:24px;">Producto</th>
                            <th>Costo</th><th>Precio</th><th>Vendidos</th>
                            <th>Utilidad</th><th>Margen</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($utilidades as $u): ?>
                        <tr>
                            <td style="padding-left:24px;" class="fw-bold"><?= htmlspecialchars($u['nombre']) ?></td>
                            <td style="color:#888;">$<?= number_format($u['costo'],0,',','.') ?></td>
                            <td style="color:#0f3460;font-weight:600;">$<?= number_format($u['precio'],0,',','.') ?></td>
                            <td><span class="status-badge badge-enviado"><?= $u['vendidos'] ?></span></td>
                            <td class="fw-bold" style="color:<?= $u['utilidad']>0?'#27ae60':'#e94560'; ?>">$<?= number_format($u['utilidad'],0,',','.') ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="max-width:80px;">
                                        <div class="progress-bar" style="width:<?= min($u['margen'],100) ?>%;background:linear-gradient(90deg,#e94560,#0f3460);"></div>
                                    </div>
                                    <small class="fw-bold"><?= $u['margen'] ?>%</small>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($utilidades)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Sin datos</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- HISTÓRICO -->
        <div class="tab-pane fade" id="tabHistorico">
            <div class="admin-card">
                <div class="card-header"><i class="fas fa-history header-icon"></i>Histórico de Ventas</div>
                <div class="card-body">
                    <form class="d-flex align-items-end gap-3 mb-4 flex-wrap" method="get">
                        <div>
                            <label class="form-label">Desde</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fecha_inicio) ?>">
                        </div>
                        <div>
                            <label class="form-label">Hasta</label>
                            <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fecha_fin) ?>">
                        </div>
                        <button type="submit" class="btn-primary-admin">Filtrar</button>
                    </form>
                    <canvas id="grafico" height="80" class="mb-4"></canvas>
                    <table class="admin-table">
                        <thead><tr><th style="padding-left:24px;">Fecha</th><th>Ingresos</th></tr></thead>
                        <tbody>
                        <?php foreach ($historial as $h): ?>
                        <tr>
                            <td style="padding-left:24px;"><?= $h['dia'] ?></td>
                            <td class="fw-bold" style="color:#27ae60;">$<?= number_format($h['ingresos'],0,',','.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($historial)): ?>
                        <tr><td colspan="2" class="text-center text-muted py-4">Sin datos en el periodo</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modales pedidos -->
<?php foreach ($ultimosPedidos as $p): ?>
<div class="modal fade" id="modalPedido<?= $p['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-shopping-bag me-2"></i>Pedido #<?= $p['id'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <p class="text-muted small mb-1">CLIENTE</p><p class="fw-bold"><?= htmlspecialchars($p['usuario']) ?></p>
                    <p class="text-muted small mb-1">TELÉFONO</p><p><?= htmlspecialchars($p['telefono']??'-') ?></p>
                    <p class="text-muted small mb-1">DIRECCIÓN</p><p><?= htmlspecialchars($p['direccion']??'-') ?></p>
                </div>
                <div class="col-md-6">
                    <p class="text-muted small mb-1">FECHA</p><p class="fw-bold"><?= date('d/m/Y H:i', strtotime($p['fecha'])) ?></p>
                    <p class="text-muted small mb-1">ESTADO</p>
                    <?php $cls = match($p['estado']) { 'pendiente'=>'badge-pendiente','entregado','completado'=>'badge-completado','cancelado'=>'badge-cancelado',default=>'' }; ?>
                    <p><span class="status-badge <?= $cls ?>"><?= ucfirst($p['estado']) ?></span></p>
                    <p class="text-muted small mb-1">TOTAL</p><p class="fw-bold" style="color:#e94560;font-size:1.2rem;">$<?= number_format($p['total'],0,',','.') ?></p>
                </div>
            </div>
            <hr>
            <?php
            $sp = $pdo->prepare("SELECT pp.*, pr.nombre, pr.imagen FROM pedido_productos pp JOIN productos pr ON pp.producto_id=pr.id WHERE pp.pedido_id=?");
            $sp->execute([$p['id']]);
            foreach ($sp->fetchAll() as $prod):
            ?>
            <div class="d-flex align-items-center gap-3 mb-3 p-3 rounded-3" style="background:#f4f6fb;">
                <img src="../<?= htmlspecialchars($prod['imagen']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:10px;">
                <div class="flex-grow-1 fw-bold"><?= htmlspecialchars($prod['nombre']) ?> <span class="text-muted fw-normal">x<?= $prod['cantidad'] ?></span></div>
                <div class="fw-bold" style="color:#0f3460;">$<?= number_format($prod['precio']*$prod['cantidad'],0,',','.') ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="modal-footer"><button type="button" class="btn-secondary-admin" data-bs-dismiss="modal">Cerrar</button></div>
    </div></div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('grafico');
if (ctx) {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($historial,'dia')) ?>,
            datasets: [{
                label: 'Ingresos',
                data: <?= json_encode(array_column($historial,'ingresos')) ?>,
                borderColor: '#e94560',
                backgroundColor: 'rgba(233,69,96,0.1)',
                fill: true, tension: 0.4, pointBackgroundColor: '#e94560'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { color: '#f0f0f0' } }, x: { grid: { display: false } } }
        }
    });
}
</script>
</body>
</html>
