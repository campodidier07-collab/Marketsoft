<?php
session_start();
require_once '../includes/db.php';

if (isset($_GET['reactivar'])) {
    $pdo->prepare('UPDATE productos SET activo=1 WHERE id=?')->execute([$_GET['reactivar']]);
    header('Location: gestion_inventario.php?success=1'); exit;
}
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login/login.php"); exit;
}
if (isset($_GET['get_producto']) && is_numeric($_GET['get_producto'])) {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE id=?');
    $stmt->execute([$_GET['get_producto']]);
    header('Content-Type: application/json');
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC)); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare('UPDATE productos SET activo=0 WHERE id=?')->execute([$_GET['delete']]);
    header('Location: gestion_inventario.php?success=1'); exit;
}

$categorias = ['Frutas y Verduras','Carnes','Lácteos','Bebidas','Panadería','Abarrotes','Limpieza y Hogar','Cereales'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $precio = $_POST['precio'] ?? '';
    $costo = $_POST['costo'] ?? '';
    $cantidad = $_POST['cantidad'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $imagen = '';
    if (!$id || ($_FILES['imagen']['name'] ?? '')) {
        if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
            if (!$id) $error = 'La imagen es obligatoria.';
        } else {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $nombreImagen = uniqid('prod_').'.'.$ext;
            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], '../img/productos/'.$nombreImagen)) $error = 'Error al subir la imagen.';
            else $imagen = 'img/productos/'.$nombreImagen;
        }
    } else {
        $imagen = $_POST['imagen_actual'] ?? '';
    }
    if (!$error) {
        if ($id) $pdo->prepare('UPDATE productos SET nombre=?,descripcion=?,precio=?,costo=?,cantidad=?,categoria=?,imagen=? WHERE id=?')->execute([$nombre,$descripcion,$precio,$costo,$cantidad,$categoria,$imagen,$id]);
        else $pdo->prepare('INSERT INTO productos (nombre,descripcion,precio,costo,cantidad,categoria,imagen) VALUES (?,?,?,?,?,?,?)')->execute([$nombre,$descripcion,$precio,$costo,$cantidad,$categoria,$imagen]);
        header('Location: gestion_inventario.php?success=1'); exit;
    }
}

$categoria_filtro = $_GET['categoria_filtro'] ?? '';
$ver_inactivos = isset($_GET['ver_inactivos']) && $_GET['ver_inactivos'] == '1';
if ($categoria_filtro && in_array($categoria_filtro, $categorias)) {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE categoria=? AND activo=? ORDER BY nombre');
    $stmt->execute([$categoria_filtro, $ver_inactivos ? 0 : 1]);
} else {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE activo=? ORDER BY nombre');
    $stmt->execute([$ver_inactivos ? 0 : 1]);
}
$productos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario | MARKETSOFT Admin</title>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="page-title">Gestión de Inventario</div>
            <div class="page-subtitle"><?= count($productos) ?> productos <?= $ver_inactivos ? 'inactivos' : 'activos' ?></div>
        </div>
        <button type="button" class="btn-primary-admin" data-bs-toggle="modal" data-bs-target="#modalAgregar">
            <i class="fas fa-plus me-2"></i>Agregar Producto
        </button>
    </div>
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success mb-4"><i class="fas fa-check-circle me-2"></i>Operación realizada correctamente.</div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger mb-4"><i class="fas fa-exclamation-circle me-2"></i><?= $error ?></div>
    <?php endif; ?>
    <div class="admin-card mb-4">
        <div class="card-body" style="padding:16px 24px;">
            <form method="get" class="d-flex align-items-center gap-3 flex-wrap">
                <label class="form-label mb-0">Categoría:</label>
                <select name="categoria_filtro" class="form-select" style="width:auto;" onchange="this.form.submit()">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= $cat ?>" <?= $categoria_filtro==$cat?'selected':'' ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($ver_inactivos): ?>
                <a href="gestion_inventario.php" class="btn-secondary-admin" style="padding:8px 16px;font-size:0.85rem;"><i class="fas fa-check me-1"></i>Ver Activos</a>
                <?php else: ?>
                <a href="gestion_inventario.php?ver_inactivos=1" class="btn-secondary-admin" style="padding:8px 16px;font-size:0.85rem;"><i class="fas fa-archive me-1"></i>Ver Inactivos</a>
                <?php endif; ?>
                <?php if ($categoria_filtro): ?>
                <a href="gestion_inventario.php" class="btn-secondary-admin" style="padding:8px 16px;font-size:0.85rem;"><i class="fas fa-times me-1"></i>Limpiar</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="admin-card">
        <div class="card-header"><i class="fas fa-boxes header-icon"></i>Productos</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr>
                        <th style="padding-left:24px;">Imagen</th>
                        <th>Nombre</th><th>Categoría</th><th>Precio</th>
                        <th>Costo</th><th>Ganancia</th><th>Stock</th>
                        <th>Estado</th><th class="text-center">Acciones</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($productos as $row): ?>
                    <tr>
                        <td style="padding-left:24px;"><img src="../<?= htmlspecialchars($row['imagen']) ?>" style="width:52px;height:52px;object-fit:cover;border-radius:10px;"></td>
                        <td class="fw-bold"><?= htmlspecialchars($row['nombre']) ?></td>
                        <td><span class="status-badge" style="background:#e3f2fd;color:#0f3460;border:1px solid #bfdbfe;"><?= htmlspecialchars($row['categoria']) ?></span></td>
                        <td class="fw-bold" style="color:#0f3460;">$<?= number_format($row['precio'],0,',','.') ?></td>
                        <td style="color:#888;">$<?= number_format($row['costo'],0,',','.') ?></td>
                        <td style="color:#27ae60;font-weight:600;">$<?= number_format($row['precio']-$row['costo'],0,',','.') ?></td>
                        <td>
                            <?php if ($row['cantidad'] < 5 && $row['activo']): ?>
                            <span class="status-badge badge-cancelado"><i class="fas fa-exclamation-triangle me-1"></i><?= $row['cantidad'] ?></span>
                            <?php elseif ($row['cantidad'] < 10): ?>
                            <span class="status-badge badge-pendiente"><?= $row['cantidad'] ?></span>
                            <?php else: ?>
                            <span class="status-badge badge-completado"><?= $row['cantidad'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['activo'] ? '<span class="status-badge badge-completado">Activo</span>' : '<span class="status-badge" style="background:#f4f6fb;color:#888;border:1px solid #e0e0e0;">Inactivo</span>' ?></td>
                        <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                            <?php if ($row['activo']): ?>
                                <button class="btn-icon btn-icon-edit btn-editar" data-id="<?= $row['id'] ?>" data-bs-toggle="modal" data-bs-target="#modalEditar"><i class="fas fa-edit"></i></button>
                                <button class="btn-icon btn-icon-delete" data-bs-toggle="modal" data-bs-target="#modalEliminar<?= $row['id'] ?>"><i class="fas fa-trash"></i></button>
                            <?php else: ?>
                                <a href="gestion_inventario.php?reactivar=<?= $row['id'] ?>" class="btn-icon btn-icon-success"><i class="fas fa-undo"></i></a>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <div class="modal fade" id="modalEliminar<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog"><div class="modal-content">
                            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-trash me-2"></i>Confirmar</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">¿Desactivar <strong><?= htmlspecialchars($row['nombre']) ?></strong>?</div>
                            <div class="modal-footer">
                                <button type="button" class="btn-secondary-admin" data-bs-dismiss="modal">Cancelar</button>
                                <a href="gestion_inventario.php?delete=<?= $row['id'] ?>" class="btn-primary-admin">Desactivar</a>
                            </div>
                        </div></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($productos)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">No hay productos</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Agregar -->
<div class="modal fade" id="modalAgregar" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-plus me-2"></i>Agregar Producto</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Categoría</label>
                        <select name="categoria" class="form-select" required><option value="">Selecciona...</option>
                        <?php foreach ($categorias as $cat): ?><option value="<?= $cat ?>"><?= $cat ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control" rows="2" required></textarea></div>
                    <div class="col-md-4"><label class="form-label">Precio</label><input type="number" step="0.01" name="precio" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Costo</label><input type="number" step="0.01" name="costo" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Cantidad</label><input type="number" name="cantidad" class="form-control" required></div>
                    <div class="col-12"><label class="form-label">Imagen</label><input type="file" name="imagen" class="form-control" accept="image/*" required></div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn-secondary-admin" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-primary-admin"><i class="fas fa-save me-2"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div></div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Producto</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="imagen_actual" id="edit_imagen_actual">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nombre</label><input type="text" name="nombre" id="edit_nombre" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Categoría</label>
                        <select name="categoria" id="edit_categoria" class="form-select" required><option value="">Selecciona...</option>
                        <?php foreach ($categorias as $cat): ?><option value="<?= $cat ?>"><?= $cat ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" id="edit_descripcion" class="form-control" rows="2" required></textarea></div>
                    <div class="col-md-4"><label class="form-label">Precio</label><input type="number" step="0.01" name="precio" id="edit_precio" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Costo</label><input type="number" step="0.01" name="costo" id="edit_costo" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Cantidad</label><input type="number" name="cantidad" id="edit_cantidad" class="form-control" required></div>
                    <div class="col-12"><label class="form-label">Imagen (opcional)</label><input type="file" name="imagen" class="form-control" accept="image/*">
                        <img id="edit_preview" src="" style="max-width:100px;border-radius:10px;margin-top:8px;display:none;">
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn-secondary-admin" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-primary-admin"><i class="fas fa-save me-2"></i>Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.btn-editar').forEach(btn => {
    btn.addEventListener('click', function() {
        fetch('gestion_inventario.php?get_producto=' + this.dataset.id)
            .then(r => r.json()).then(d => {
                document.getElementById('edit_id').value = d.id;
                document.getElementById('edit_nombre').value = d.nombre;
                document.getElementById('edit_descripcion').value = d.descripcion;
                document.getElementById('edit_precio').value = d.precio;
                document.getElementById('edit_costo').value = d.costo;
                document.getElementById('edit_cantidad').value = d.cantidad;
                document.getElementById('edit_categoria').value = d.categoria;
                document.getElementById('edit_imagen_actual').value = d.imagen;
                const p = document.getElementById('edit_preview');
                if (d.imagen) { p.src = '../' + d.imagen; p.style.display = 'block'; } else p.style.display = 'none';
            });
    });
});
</script>
</body>
</html>
