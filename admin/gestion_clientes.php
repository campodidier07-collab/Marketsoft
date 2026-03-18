<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login/login.php"); exit;
}

$success = $error = '';
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuario_id=? AND estado NOT IN ('cancelado','completado','entregado')");
    $stmt->execute([$del_id]);
    if ($stmt->fetchColumn() > 0) $error = 'No se puede eliminar: el cliente tiene pedidos activos.';
    else { $pdo->prepare("DELETE FROM usuarios WHERE id=? AND rol!='admin'")->execute([$del_id]); $success = 'Cliente eliminado.'; }
}

$busqueda = $_GET['busqueda'] ?? '';
$params = [];
$where = "rol != 'admin'";
if ($busqueda) {
    $where .= " AND (u.nombre LIKE ? OR u.correo LIKE ? OR u.telefono LIKE ?)";
    $b = "%$busqueda%"; $params = [$b,$b,$b];
}

$stmt = $pdo->prepare("SELECT u.*, COUNT(p.id) as total_pedidos, SUM(CASE WHEN p.estado IN ('enviado','entregado','completado') THEN p.total ELSE 0 END) as total_gastado, MAX(p.fecha) as ultimo_pedido FROM usuarios u LEFT JOIN pedidos p ON u.id=p.usuario_id WHERE $where GROUP BY u.id ORDER BY u.nombre");
$stmt->execute($params);
$clientes = $stmt->fetchAll();

$total_clientes = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol!='admin'")->fetchColumn();
$total_ventas   = $pdo->query("SELECT IFNULL(SUM(total),0) FROM pedidos WHERE estado IN ('enviado','entregado','completado')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes | MARKETSOFT Admin</title>
    <link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="page-title">Gestión de Clientes</div>
            <div class="page-subtitle"><?= $total_clientes ?> clientes registrados</div>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success mb-4"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger mb-4"><i class="fas fa-exclamation-circle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#0f3460,#16213e)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value"><?= $total_clientes ?></div><div class="stat-label">Total Clientes</div></div>
                    <i class="fas fa-users stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#27ae60,#1e8449)">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="stat-value" style="font-size:1.3rem;">$<?= number_format($total_ventas/1000,1) ?>K</div><div class="stat-label">Total Ventas</div></div>
                    <i class="fas fa-dollar-sign stat-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Búsqueda -->
    <div class="admin-card mb-4">
        <div class="card-body" style="padding:16px 24px;">
            <form method="GET" class="d-flex align-items-center gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-2 flex-grow-1">
                    <i class="fas fa-search" style="color:#aaa;"></i>
                    <input type="text" name="busqueda" class="form-control" placeholder="Buscar por nombre, correo o teléfono..." value="<?= htmlspecialchars($busqueda) ?>" style="max-width:400px;">
                </div>
                <button type="submit" class="btn-primary-admin" style="padding:10px 20px;">Buscar</button>
                <?php if ($busqueda): ?>
                <a href="gestion_clientes.php" class="btn-secondary-admin" style="padding:10px 16px;">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabla -->
    <div class="admin-card">
        <div class="card-header"><i class="fas fa-users header-icon"></i>Clientes (<?= count($clientes) ?>)</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr>
                        <th style="padding-left:24px;">Cliente</th>
                        <th>Contacto</th>
                        <th>Dirección</th>
                        <th>Pedidos</th>
                        <th>Total Gastado</th>
                        <th>Último Pedido</th>
                        <th class="text-center">Acciones</th>
                    </tr></thead>
                    <tbody>
                    <?php if (empty($clientes)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No se encontraron clientes</td></tr>
                    <?php else: ?>
                    <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td style="padding-left:24px;">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#e94560,#0f3460);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:0.9rem;flex-shrink:0;">
                                    <?= strtoupper(substr($c['nombre'],0,1)) ?>
                                </div>
                                <div>
                                    <div class="fw-bold"><?= htmlspecialchars($c['nombre']) ?></div>
                                    <small style="color:#aaa;"><?= htmlspecialchars($c['correo']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td><small><?= htmlspecialchars($c['telefono']??'-') ?></small></td>
                        <td><small style="color:#888;"><?= htmlspecialchars(mb_substr($c['direccion']??'-',0,30)) ?>...</small></td>
                        <td><span class="status-badge badge-enviado"><?= $c['total_pedidos'] ?></span></td>
                        <td class="fw-bold" style="color:<?= $c['total_gastado']>0?'#27ae60':'#aaa'; ?>">
                            $<?= number_format($c['total_gastado']??0,0,',','.') ?>
                        </td>
                        <td><small style="color:#aaa;"><?= $c['ultimo_pedido'] ? date('d/m/Y', strtotime($c['ultimo_pedido'])) : 'Sin pedidos' ?></small></td>
                        <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                                <button class="btn-icon btn-icon-view" onclick="verDetalles(<?= $c['id'] ?>)" title="Ver detalles"><i class="fas fa-eye"></i></button>
                                <button class="btn-icon btn-icon-edit" onclick="editarCliente(<?= $c['id'] ?>)" title="Editar"><i class="fas fa-edit"></i></button>
                                <a href="?delete=<?= $c['id'] ?>" class="btn-icon btn-icon-delete" title="Eliminar" onclick="return confirm('¿Eliminar este cliente?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalles -->
<div class="modal fade" id="modalDetalles" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user me-2"></i>Detalles del Cliente</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="detallesCliente"></div>
        </div>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Cliente</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="formEditarCliente" method="POST">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="mb-3"><label class="form-label">Nombre</label><input type="text" class="form-control" id="edit_nombre" name="nombre" required></div>
                    <div class="mb-3"><label class="form-label">Correo</label><input type="email" class="form-control" id="edit_correo" name="correo" required></div>
                    <div class="mb-3"><label class="form-label">Teléfono</label><input type="tel" class="form-control" id="edit_telefono" name="telefono"></div>
                    <div class="mb-3"><label class="form-label">Dirección</label><textarea class="form-control" id="edit_direccion" name="direccion" rows="3"></textarea></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary-admin" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn-primary-admin" onclick="guardarCliente()"><i class="fas fa-save me-2"></i>Guardar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function verDetalles(id) {
    fetch(`ajax_clientes.php?action=detalles&id=${id}`)
        .then(r => r.json()).then(data => {
            if (data.success) { document.getElementById('detallesCliente').innerHTML = data.html; new bootstrap.Modal(document.getElementById('modalDetalles')).show(); }
        });
}
function editarCliente(id) {
    fetch(`ajax_clientes.php?action=obtener&id=${id}`)
        .then(r => r.json()).then(data => {
            if (data.success) {
                const c = data.cliente;
                document.getElementById('edit_id').value = c.id;
                document.getElementById('edit_nombre').value = c.nombre;
                document.getElementById('edit_correo').value = c.correo;
                document.getElementById('edit_telefono').value = c.telefono || '';
                document.getElementById('edit_direccion').value = c.direccion || '';
                new bootstrap.Modal(document.getElementById('modalEditar')).show();
            }
        });
}
function guardarCliente() {
    const fd = new FormData(document.getElementById('formEditarCliente'));
    fd.append('action','actualizar');
    fetch('ajax_clientes.php', { method:'POST', body:fd })
        .then(r => r.json()).then(data => { if (data.success) location.reload(); else alert('Error: '+data.message); });
}
</script>
</body>
</html>
