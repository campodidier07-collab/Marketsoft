<?php
require_once 'models/Usuario.php';

class AuthController {
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo    = trim($_POST['correo']);
            $contrasena = trim($_POST['contrasena']);
            
            if (empty($correo) || empty($contrasena)) {
                $error = "Todos los campos son obligatorios.";
            } else {
                $usuarioModel = new Usuario();
                $usuario = $usuarioModel->getUsuarioPorCorreo($correo);
                
                if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
                    $_SESSION['user_id']    = $usuario['id'];
                    $_SESSION['user_name']  = $usuario['nombre'];
                    $_SESSION['user_email'] = $usuario['correo'];
                    $_SESSION['user_role']  = $usuario['rol'];
                    
                    if ($usuario['rol'] === 'admin') {
                        header("Location: admin/dashboard.php");
                    } elseif ($usuario['rol'] === 'trabajador') {
                        header("Location: trabajador/dashboard.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit;
                } else {
                    $error = "Correo o contraseña incorrectos.";
                }
            }
        }
        
        require_once 'views/auth/login.php';
    }

    public function registro() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre    = trim($_POST['nombre'] ?? '');
            $correo    = trim($_POST['correo'] ?? '');
            $telefono  = trim($_POST['telefono'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            $contrasena = trim($_POST['contrasena'] ?? '');
            
            if (empty($nombre) || empty($correo) || empty($telefono) || empty($direccion) || empty($contrasena)) {
                $error = "Todos los campos son obligatorios.";
            } elseif (strlen($contrasena) < 4) {
                $error = "La contraseña debe tener al menos 4 caracteres.";
            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $error = "El formato del correo no es válido.";
            } else {
                $usuarioModel = new Usuario();
                $existe = $usuarioModel->getUsuarioPorCorreo($correo);
                if ($existe) {
                    $error = "El correo ya está registrado.";
                } else {
                    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
                    $usuarioModel->crearUsuario($nombre, $correo, $telefono, $direccion, $hash);
                    header("Location: index.php?controller=auth&action=login");
                    exit;
                }
            }
        }
        require_once 'views/auth/registro.php';
    }

    public function logout() {
        session_unset();
        session_destroy();
        header("Location: index.php");
        exit;
    }

    public function perfil() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?controller=auth&action=login");
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $success = $error = '';
        
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) {
            header("Location: index.php?controller=auth&action=login");
            exit;
        }

        $es_admin = ($usuario['rol'] === 'admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre    = trim($_POST['nombre'] ?? '');
            $correo    = trim($_POST['correo'] ?? '');
            $telefono  = trim($_POST['telefono'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            $contrasena_actual  = $_POST['contrasena_actual'] ?? '';
            $nueva_contrasena   = $_POST['nueva_contrasena'] ?? '';
            $confirmar_contrasena = $_POST['confirmar_contrasena'] ?? '';

            if (empty($nombre) || empty($correo)) {
                $error = 'Nombre y correo son obligatorios.';
            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $error = 'Correo electrónico inválido.';
            } else {
                $stmt = $db->prepare("SELECT id FROM usuarios WHERE correo=? AND id!=?");
                $stmt->execute([$correo, $_SESSION['user_id']]);
                if ($stmt->fetch()) {
                    $error = 'El correo ya está registrado por otro usuario.';
                } else {
                    if (!empty($nueva_contrasena)) {
                        if (empty($contrasena_actual)) $error = 'Debe ingresar su contraseña actual.';
                        elseif (!password_verify($contrasena_actual, $usuario['contrasena'])) $error = 'La contraseña actual es incorrecta.';
                        elseif (strlen($nueva_contrasena) < 4) $error = 'La nueva contraseña debe tener al menos 4 caracteres.';
                        elseif ($nueva_contrasena !== $confirmar_contrasena) $error = 'Las contraseñas no coinciden.';
                        else {
                            $hash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
                            $db->prepare("UPDATE usuarios SET nombre=?,correo=?,telefono=?,direccion=?,contrasena=? WHERE id=?")->execute([$nombre,$correo,$telefono,$direccion,$hash,$_SESSION['user_id']]);
                            $success = 'Perfil actualizado correctamente.';
                        }
                    } else {
                        $db->prepare("UPDATE usuarios SET nombre=?,correo=?,telefono=?,direccion=? WHERE id=?")->execute([$nombre,$correo,$telefono,$direccion,$_SESSION['user_id']]);
                        $success = 'Perfil actualizado correctamente.';
                    }
                    if ($success) {
                        $_SESSION['user_name'] = $nombre;
                        $_SESSION['user_email'] = $correo;
                        $stmt = $db->prepare("SELECT * FROM usuarios WHERE id=?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $usuario = $stmt->fetch();
                    }
                }
            }
        }

        if (!$es_admin) {
            $stmt = $db->prepare("SELECT COUNT(*) as total_pedidos, SUM(CASE WHEN estado IN ('enviado','entregado','completado') THEN total ELSE 0 END) as total_gastado, MAX(fecha) as ultimo_pedido FROM pedidos WHERE usuario_id=?");
            $stmt->execute([$_SESSION['user_id']]);
            $stats = $stmt->fetch();
            $stmt = $db->prepare("SELECT p.*, COUNT(pp.id) as total_productos FROM pedidos p LEFT JOIN pedido_productos pp ON p.id=pp.pedido_id WHERE p.usuario_id=? GROUP BY p.id ORDER BY p.fecha DESC LIMIT 5");
            $stmt->execute([$_SESSION['user_id']]);
            $ultimos_pedidos = $stmt->fetchAll();
        } else {
            $total_clientes = $db->query("SELECT COUNT(*) FROM usuarios WHERE rol='cliente'")->fetchColumn();
            $total_productos = $db->query("SELECT COUNT(*) FROM productos")->fetchColumn();
            $total_pedidos_sistema = $db->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
            $total_ventas = $db->query("SELECT SUM(total) FROM pedidos WHERE estado IN ('enviado','entregado','completado')")->fetchColumn() ?? 0;
        }

        require_once 'views/auth/perfil.php';
    }
}
