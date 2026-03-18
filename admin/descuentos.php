<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login/login.php"); exit;
}

$stmt = $pdo->query('SELECT id, nombre FROM productos ORDER BY nombre');
$productos = $stmt->fetchAll();

$success = $error = '';
$editando = false;
$descuento = ['id'=>'','codigo'=>'','valor'=>'','producto_id'=>'','valido'=>1];

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM descuentos WHERE id=?');
    $stmt->execute([$_GET['edit']]);
    $descuento = $stmt->fetch();
    $editando = true;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = $_POST['codigo'] ?? '';
    $valor = $_POST['valor'] ?? '';
    $producto_id = $_POST['producto_id'] ?? '';
    $valido = isset($_POST['valido']) ? 1 : 0;
    $id = $_POST['id'] ?? '';
    if (!$codigo || !$valor || !$producto_id) $error = 'Todos los campos son obligatorios.';
    elseif ($valor < 0 || $valor > 100) $error = 'El porcentaje debe estar entre 0 y 100.';
    else {
        if ($editando) $pdo->prepare('UPDATE descuentos SET codigo=?,valor=?,producto_id=?,valido=? WHERE id=?')->execute([$codigo,$valor,$producto_id,$valido,$id]);
        else $pdo->prepare('INSERT INTO descuentos (codigo,valor,producto_id,valido) VALUES (?,?,?,?)')->execute([$codigo,$valor,$producto_id,$valido]);
        header('Location: descuentos.php?success=1'); exit;
    }
}
if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM descuentos WHERE id=?')->execute([$_GET['delete']]);
    header('Location: descuentos.php?success=1'); exit;
}

$stmt = $pdo->query('SELECT d.*, p.nombre as producto_nombre FROM descuentos d JOIN productos p ON d.producto_id=p.id ORDER BY d.id DESC');
$descuentos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Descuentos | MARKETSOFT Admin</title>
    <link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="page-title">Gestión de Descuentos</div>
            <div class="page-subtitle"><?= count($descuentos) ?> descuentos registrados</div>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success mb-4"><i class="fas fa-check-circle me-2"></i>Operación realizada correctamente.</div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger mb-4"><i class="fas fa-exclamation-circle me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formulario -->
        <div class="col-lg-4">
            <div class="admin-card">
                <div class="card-header">
                    <i class="fas fa-<?= $editando?'edit':'plus' ?> header-icon"></i>
                    <?= $editando ? 'Editar Descuento' : 'Nuevo Descuento' ?>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($descuento['id']) ?>">
                        <div class="mb-3">
                            <label class="form-label">Código</label>
                            <input type="text" name="codigo" class="form-control" value="<?= htmlspecialchars($descuento['codigo']) ?>" required placeholder="Ej: DESC10">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Porcentaje (%)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="valor" class="form-control" value="<?= htmlspecialchars($descuento['valor']) ?>" required min="0" max="100">
                                <span class="input-group-text" style="border-radius:0 10px 10px 0;border:1.5px solid #e0e0e0;border-left:none;background:#f4f6fb;font-weight:700;">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Producto</label>
                            <select name="producto_id" class="form-select" required>
                                <option value="">Selecciona un producto</option>
                                <?php foreach ($productos as $prod): ?>
                                <option value="<?= $prod['id'] ?>" <?= $descuento['producto_id']==$prod['id']?'selected':'' ?>><?= htmlspecialchars($prod['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="valido" id="valido" <?= $descuento['valido']?'checked':'' ?>>
                                <label class="form-check-label fw-600" for="valido">Descuento activo</label>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if ($editando): ?>
                            <a href="descuentos.php" class="btn-secondary-admin flex-grow-1 text-center">Cancelar</a>
                            <?php endif; ?>
                            <button type="submit" class="btn-primary-admin flex-grow-1">
                                <i class="fas fa-save me-2"></i><?= $editando?'Actualizar':'Agregar' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista -->
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="card-header"><i class="fas fa-tags header-icon"></i>Lista de Descuentos</div>
                <div class="card-body p-0">
                    <table class="admin-table">
                        <thead><tr>
                            <th style="padding-left:24px;">Código</th>
                            <th>Producto</th>
                            <th>Descuento</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($descuentos as $row): ?>
                        <tr>
                            <td style="padding-left:24px;">
                                <span class="fw-bold" style="font-family:monospace;background:#f4f6fb;padding:4px 10px;border-radius:6px;font-size:0.9rem;"><?= htmlspecialchars($row['codigo']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($row['producto_nombre']) ?></td>
                            <td>
                                <span class="status-badge" style="background:linear-gradient(135deg,#e94560,#c73652);color:#fff;border:none;font-size:0.85rem;">
                                    -<?= htmlspecialchars($row['valor']) ?>%
                                </span>
                            </td>
                            <td>
                                <?php if ($row['valido']): ?>
                                <span class="status-badge badge-completado"><i class="fas fa-check me-1"></i>Activo</span>
                                <?php else: ?>
                                <span class="status-badge" style="background:#f4f6fb;color:#888;border:1px solid #e0e0e0;">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    <a href="descuentos.php?edit=<?= $row['id'] ?>" class="btn-icon btn-icon-edit" title="Editar"><i class="fas fa-edit"></i></a>
                                    <a href="descuentos.php?delete=<?= $row['id'] ?>" class="btn-icon btn-icon-delete" title="Eliminar" onclick="return confirm('¿Eliminar este descuento?')"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($descuentos)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-5">No hay descuentos registrados</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
