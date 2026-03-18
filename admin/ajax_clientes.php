<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

header('Content-Type: application/json');

// Detalles del cliente
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'detalles') {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("
        SELECT u.*,
               COUNT(p.id) as total_pedidos,
               SUM(CASE WHEN p.estado IN ('enviado','entregado','completado') THEN p.total ELSE 0 END) as total_gastado,
               MAX(p.fecha) as ultimo_pedido,
               MIN(p.fecha) as primer_pedido
        FROM usuarios u
        LEFT JOIN pedidos p ON u.id = p.usuario_id
        WHERE u.id = ? AND u.rol != 'admin'
        GROUP BY u.id
    ");
    $stmt->execute([$id]);
    $c = $stmt->fetch();

    if (!$c) { echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']); exit; }

    $promedio = $c['total_pedidos'] > 0
        ? '$' . number_format(($c['total_gastado'] ?? 0) / $c['total_pedidos'], 0, ',', '.')
        : '$0';

    $html  = "<div class='row'>";
    $html .= "<div class='col-md-6'><h6>Información Personal</h6><table class='table table-sm'>";
    $html .= "<tr><td><strong>ID:</strong></td><td>" . (int)$c['id'] . "</td></tr>";
    $html .= "<tr><td><strong>Nombre:</strong></td><td>" . htmlspecialchars($c['nombre']) . "</td></tr>";
    $html .= "<tr><td><strong>Correo:</strong></td><td>" . htmlspecialchars($c['correo']) . "</td></tr>";
    $html .= "<tr><td><strong>Teléfono:</strong></td><td>" . htmlspecialchars($c['telefono'] ?? 'No registrado') . "</td></tr>";
    $html .= "<tr><td><strong>Dirección:</strong></td><td>" . htmlspecialchars($c['direccion'] ?? 'No registrada') . "</td></tr>";
    $html .= "<tr><td><strong>Registro:</strong></td><td>" . date('d/m/Y', strtotime($c['creado_en'] ?? 'now')) . "</td></tr>";
    $html .= "</table></div>";

    $html .= "<div class='col-md-6'><h6>Estadísticas de Compras</h6><table class='table table-sm'>";
    $html .= "<tr><td><strong>Total Pedidos:</strong></td><td><span class='badge bg-info'>" . (int)$c['total_pedidos'] . "</span></td></tr>";
    $html .= "<tr><td><strong>Total Gastado:</strong></td><td><span class='text-success fw-bold'>$" . number_format($c['total_gastado'] ?? 0, 0, ',', '.') . "</span></td></tr>";
    $html .= "<tr><td><strong>Primer Pedido:</strong></td><td>" . ($c['primer_pedido'] ? date('d/m/Y', strtotime($c['primer_pedido'])) : 'Sin pedidos') . "</td></tr>";
    $html .= "<tr><td><strong>Último Pedido:</strong></td><td>" . ($c['ultimo_pedido'] ? date('d/m/Y', strtotime($c['ultimo_pedido'])) : 'Sin pedidos') . "</td></tr>";
    $html .= "<tr><td><strong>Promedio:</strong></td><td>" . $promedio . "</td></tr>";
    $html .= "</table></div></div>";

    // Historial de pedidos
    $stmt2 = $pdo->prepare("
        SELECT p.*, COUNT(pp.id) as total_productos
        FROM pedidos p
        LEFT JOIN pedido_productos pp ON p.id = pp.pedido_id
        WHERE p.usuario_id = ?
        GROUP BY p.id
        ORDER BY p.fecha DESC LIMIT 10
    ");
    $stmt2->execute([$id]);
    $pedidos = $stmt2->fetchAll();

    if (!empty($pedidos)) {
        $html .= "<hr><h6>Últimos Pedidos</h6><div class='table-responsive'><table class='table table-sm table-striped'>";
        $html .= "<thead class='table-dark'><tr><th>ID</th><th>Fecha</th><th>Total</th><th>Productos</th><th>Estado</th></tr></thead><tbody>";
        foreach ($pedidos as $p) {
            $cls = match($p['estado']) {
                'pendiente'  => 'warning',
                'enviado'    => 'info',
                'entregado','completado' => 'success',
                'cancelado'  => 'danger',
                default      => 'secondary'
            };
            $html .= "<tr><td>{$p['id']}</td><td>" . date('d/m/Y H:i', strtotime($p['fecha'])) . "</td>";
            $html .= "<td>$" . number_format($p['total'], 0, ',', '.') . "</td><td>{$p['total_productos']}</td>";
            $html .= "<td><span class='badge bg-{$cls}'>" . ucfirst($p['estado']) . "</span></td></tr>";
        }
        $html .= "</tbody></table></div>";
    }

    echo json_encode(['success' => true, 'html' => $html]);
    exit;
}

// Obtener datos para editar
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'obtener') {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND rol != 'admin'");
    $stmt->execute([$id]);
    $c = $stmt->fetch();
    if (!$c) { echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']); exit; }
    echo json_encode(['success' => true, 'cliente' => $c]);
    exit;
}

// Actualizar cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'actualizar') {
    $id        = (int)$_POST['id'];
    $nombre    = trim($_POST['nombre'] ?? '');
    $correo    = trim($_POST['correo'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    if (empty($nombre) || empty($correo)) {
        echo json_encode(['success' => false, 'message' => 'Nombre y correo son obligatorios']); exit;
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Correo inválido']); exit;
    }
    $dup = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ? AND id != ?");
    $dup->execute([$correo, $id]);
    if ($dup->fetch()) {
        echo json_encode(['success' => false, 'message' => 'El correo ya está registrado por otro usuario']); exit;
    }

    try {
        $pdo->prepare("UPDATE usuarios SET nombre=?, correo=?, telefono=?, direccion=? WHERE id=? AND rol!='admin'")
            ->execute([$nombre, $correo, $telefono, $direccion, $id]);
        echo json_encode(['success' => true, 'message' => 'Cliente actualizado correctamente']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el cliente']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Acción no válida']);
