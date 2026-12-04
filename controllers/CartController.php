<?php
require_once 'models/Pedido.php';
require_once 'models/Producto.php';

class CartController {
    public function index() {
        if (!isset($_SESSION['user_id'])) { 
            header("Location: index.php?controller=auth&action=login"); 
            exit; 
        }
        
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        // Handles cart actions from form posts
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action      = $_POST['action'] ?? '';
            $producto_id = (int)($_POST['producto_id'] ?? 0);
            
            switch ($action) {
                case 'agregar':
                    $cantidad = (int)($_POST['cantidad'] ?? 1);
                    $productoModel = new Producto();
                    $db = Database::getInstance()->getConnection();
                    $stmt = $db->prepare("SELECT * FROM productos WHERE id = ? AND cantidad > 0");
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
        }
        
        $productoModel = new Producto();
        $descuentos = $productoModel->getDescuentosActivos();
        
        require_once 'views/cart/index.php';
    }

    public function checkout() {
        if (!isset($_SESSION['user_id'])) { 
            header("Location: index.php?controller=auth&action=login"); 
            exit; 
        }
        if (!isset($_SESSION['carrito']) || empty($_SESSION['carrito'])) { 
            header("Location: index.php?controller=cart&action=index"); 
            exit; 
        }
        
        $productoModel = new Producto();
        $descuentos = $productoModel->getDescuentosActivos();
        
        // Calculate totals and apply discounts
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
        
        // Fetch user data for form
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT direccion, telefono FROM usuarios WHERE id = ?");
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
                    // Update user details
                    $db->prepare("UPDATE usuarios SET direccion=?,telefono=? WHERE id=?")->execute([$direccion,$telefono,$_SESSION['user_id']]);
                    
                    // Create Pedido
                    $pedidoModel = new Pedido();
                    $pedidoId = $pedidoModel->crearPedido($_SESSION['user_id'], $total_precio, $direccion, $telefono, $metodo_pago, $carrito_con_descuento);
                    
                    // Clear cart
                    $_SESSION['carrito'] = [];
                    
                    // Redirect to confirmation
                    header("Location: index.php?controller=cart&action=confirmacion&id=" . $pedidoId);
                    exit;
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
        }
        
        require_once 'views/cart/checkout.php';
    }

    public function confirmacion() {
        if (!isset($_SESSION['user_id'])) { 
            header("Location: index.php?controller=auth&action=login"); 
            exit; 
        }
        
        $pedido_id = (int)($_GET['id'] ?? 0);
        
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT p.*, u.nombre as cliente_nombre, u.correo as cliente_correo 
            FROM pedidos p 
            JOIN usuarios u ON p.usuario_id = u.id 
            WHERE p.id = ? AND p.usuario_id = ?
        ");
        $stmt->execute([$pedido_id, $_SESSION['user_id']]);
        $pedido = $stmt->fetch();
        
        if (!$pedido) {
            die("Pedido no encontrado o no autorizado.");
        }
        
        $stmt = $db->prepare("
            SELECT pp.*, pr.nombre, pr.imagen, pr.precio as precio_original 
            FROM pedido_productos pp 
            JOIN productos pr ON pp.producto_id = pr.id 
            WHERE pp.pedido_id = ?
        ");
        $stmt->execute([$pedido_id]);
        $productos_pedido = $stmt->fetchAll();
        
        $total_descuento = 0;
        foreach ($productos_pedido as &$prod) {
            $prod['descuento_unitario'] = max(0, $prod['precio_original'] - $prod['precio']);
            $total_descuento += $prod['descuento_unitario'] * $prod['cantidad'];
        }
        unset($prod);
        
        require_once 'views/cart/confirmacion.php';
    }

    public function ajax() {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Usuario no autenticado']);
            exit;
        }

        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $producto_id = (int)($_POST['producto_id'] ?? 0);
            $response = ['success' => false, 'message' => '', 'data' => null];
            
            $db = Database::getInstance()->getConnection();
            
            switch ($action) {
                case 'agregar':
                    $cantidad = (int)($_POST['cantidad'] ?? 1);
                    if ($cantidad <= 0) {
                        $response = ['success' => false, 'message' => 'Cantidad debe ser mayor a 0'];
                        break;
                    }
                    $stmt = $db->prepare("SELECT * FROM productos WHERE id = ? AND cantidad > 0");
                    $stmt->execute([$producto_id]);
                    $producto = $stmt->fetch();
                    
                    if (!$producto) {
                        $response = ['success' => false, 'message' => 'Producto no disponible'];
                        break;
                    }
                    
                    $nueva_cantidad = isset($_SESSION['carrito'][$producto_id]) ? $_SESSION['carrito'][$producto_id]['cantidad'] + $cantidad : $cantidad;
                    
                    if ($nueva_cantidad > $producto['cantidad']) {
                        $response = ['success' => false, 'message' => 'Stock insuficiente. Máximo disponible: ' . $producto['cantidad']];
                        break;
                    }
                    
                    if (isset($_SESSION['carrito'][$producto_id])) {
                        $_SESSION['carrito'][$producto_id]['cantidad'] = $nueva_cantidad;
                    } else {
                        $_SESSION['carrito'][$producto_id] = [
                            'id' => $producto['id'],
                            'nombre' => $producto['nombre'],
                            'precio' => $producto['precio'],
                            'imagen' => $producto['imagen'],
                            'cantidad' => $cantidad,
                            'stock_disponible' => $producto['cantidad']
                        ];
                    }
                    
                    $response = ['success' => true, 'message' => 'Producto agregado al carrito', 'data' => $this->obtenerInfoCarrito()];
                    break;
                    
                case 'actualizar':
                    $cantidad = (int)($_POST['cantidad'] ?? 1);
                    if (!isset($_SESSION['carrito'][$producto_id])) {
                        $response = ['success' => false, 'message' => 'Producto no encontrado en el carrito'];
                        break;
                    }
                    if ($cantidad <= 0) {
                        unset($_SESSION['carrito'][$producto_id]);
                        $response = ['success' => true, 'message' => 'Producto eliminado del carrito', 'data' => $this->obtenerInfoCarrito()];
                        break;
                    }
                    $stock_disponible = $_SESSION['carrito'][$producto_id]['stock_disponible'];
                    if ($cantidad > $stock_disponible) {
                        $response = ['success' => false, 'message' => 'Stock insuficiente. Máximo disponible: ' . $stock_disponible];
                        break;
                    }
                    $_SESSION['carrito'][$producto_id]['cantidad'] = $cantidad;
                    $response = ['success' => true, 'message' => 'Cantidad actualizada', 'data' => $this->obtenerInfoCarrito()];
                    break;
                    
                case 'eliminar':
                    if (isset($_SESSION['carrito'][$producto_id])) {
                        unset($_SESSION['carrito'][$producto_id]);
                        $response = ['success' => true, 'message' => 'Producto eliminado del carrito', 'data' => $this->obtenerInfoCarrito()];
                    } else {
                        $response = ['success' => false, 'message' => 'Producto no encontrado en el carrito'];
                    }
                    break;
                    
                case 'obtener_info':
                    $response = $this->obtenerInfoCarrito();
                    break;
                    
                default:
                    $response = ['success' => false, 'message' => 'Acción no válida'];
            }
            
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
    }

    private function obtenerInfoCarrito() {
        $total_items = 0;
        $total_precio = 0;
        $items = [];
        
        foreach ($_SESSION['carrito'] as $producto_id => $item) {
            $total_items += $item['cantidad'];
            $total_precio += $item['precio'] * $item['cantidad'];
            $items[] = [
                'id' => $producto_id,
                'nombre' => $item['nombre'],
                'precio' => $item['precio'],
                'cantidad' => $item['cantidad'],
                'subtotal' => $item['precio'] * $item['cantidad']
            ];
        }
        
        return [
            'total_items' => $total_items,
            'total_precio' => $total_precio,
            'items' => $items,
            'cantidad_productos' => count($_SESSION['carrito'])
        ];
    }
}
