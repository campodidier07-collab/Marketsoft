<?php
session_start();
require_once '../includes/db.php';

$nombre    = trim($_POST['nombre'] ?? '');
$correo    = trim($_POST['correo'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$contrasena = trim($_POST['contrasena'] ?? '');
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        if (empty($nombre) || empty($correo) || empty($telefono) || empty($direccion) || empty($contrasena)) {
            $error = "Todos los campos son obligatorios.";
        } elseif (strlen($contrasena) < 4) {
            $error = "La contraseña debe tener al menos 4 caracteres.";
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = "El formato del correo no es válido.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
            $stmt->execute([$correo]);
            if ($stmt->rowCount() > 0) {
                $error = "El correo ya está registrado.";
            } else {
                $hash = password_hash($contrasena, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO usuarios (nombre, correo, telefono, direccion, contrasena) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$nombre, $correo, $telefono, $direccion, $hash]);
                header("Location: ../login/login.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        $error = "Error en el sistema.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | MARKETSOFT</title>
    <link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 20px;
        }
        body::before {
            content: '';
            position: fixed; inset: 0;
            background: url('../img/supermercado.jpg') center/cover no-repeat;
            opacity: 0.07;
            pointer-events: none;
        }
        .register-card {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            padding: 48px 40px;
            width: 100%; max-width: 520px;
            position: relative; z-index: 1;
        }
        .brand { text-align: center; margin-bottom: 32px; }
        .brand-icon { width: 72px; height: 72px; background: linear-gradient(135deg, #e94560, #c73652); border-radius: 20px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px; }
        .brand-icon i { font-size: 1.8rem; color: #fff; }
        .brand h1 { font-size: 1.8rem; font-weight: 800; color: #1a1a2e; margin: 0; }
        .brand h1 span { color: #e94560; }
        .brand p { color: #888; font-size: 0.9rem; margin-top: 4px; }
        .form-label { font-weight: 600; font-size: 0.9rem; color: #444; }
        .form-control { border-radius: 12px; border: 1.5px solid #e0e0e0; padding: 14px 16px; font-size: 0.95rem; transition: border-color 0.2s; }
        .form-control:focus { border-color: #e94560; box-shadow: 0 0 0 3px rgba(233,69,96,0.1); }
        .input-wrap { position: relative; }
        .input-wrap .toggle-pw { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #aaa; }
        .btn-register { background: linear-gradient(135deg, #e94560, #c73652); color: #fff; border: none; border-radius: 12px; padding: 14px; font-weight: 700; font-size: 1rem; width: 100%; transition: opacity 0.2s; }
        .btn-register:hover { opacity: 0.88; color: #fff; }
        .btn-login { background: #f4f6fb; color: #1a1a2e; border: 1.5px solid #e0e0e0; border-radius: 12px; padding: 12px; font-weight: 600; width: 100%; text-align: center; text-decoration: none; display: block; transition: background 0.2s; }
        .btn-login:hover { background: #e8ecf4; color: #1a1a2e; }
        .divider { display: flex; align-items: center; gap: 12px; margin: 16px 0; color: #ccc; font-size: 0.85rem; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: #e0e0e0; }
        .alert-error { background: #fff0f3; border: 1px solid #ffd0d8; color: #c0392b; border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; font-size: 0.9rem; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: rgba(255,255,255,0.7); text-decoration: none; font-size: 0.9rem; }
        .back-link a:hover { color: #fff; }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="brand">
            <div class="brand-icon"><i class="fas fa-user-plus"></i></div>
            <h1>MARKET<span>SOFT</span></h1>
            <p>Crea tu cuenta gratis</p>
        </div>

        <?php if ($error): ?>
        <div class="alert-error"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nombre completo</label>
                    <input type="text" class="form-control" name="nombre" placeholder="Tu nombre" value="<?= htmlspecialchars($nombre) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Correo electrónico</label>
                    <input type="email" class="form-control" name="correo" placeholder="tu@correo.com" value="<?= htmlspecialchars($correo) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Teléfono</label>
                    <input type="tel" class="form-control" name="telefono" placeholder="809-123-4567" value="<?= htmlspecialchars($telefono) ?>" required minlength="8">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Contraseña</label>
                    <div class="input-wrap">
                        <input type="password" class="form-control" id="contrasena" name="contrasena" placeholder="Mínimo 4 caracteres" required minlength="4">
                        <span class="toggle-pw" onclick="togglePw()"><i id="pw-icon" class="fas fa-eye"></i></span>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Dirección de entrega</label>
                    <textarea class="form-control" name="direccion" rows="2" placeholder="Tu dirección completa" required><?= htmlspecialchars($direccion) ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn-register mt-4">
                <i class="fas fa-user-plus me-2"></i>Crear Cuenta
            </button>
        </form>
        <div class="divider">o</div>
        <a href="../login/login.php" class="btn-login">
            <i class="fas fa-sign-in-alt me-2"></i>¿Ya tienes cuenta? Inicia sesión
        </a>
    </div>
    <div class="back-link">
        <a href="../index.php"><i class="fas fa-arrow-left me-1"></i>Volver al inicio</a>
    </div>

    <script>
    function togglePw() {
        const f = document.getElementById('contrasena');
        const i = document.getElementById('pw-icon');
        f.type = f.type === 'password' ? 'text' : 'password';
        i.classList.toggle('fa-eye');
        i.classList.toggle('fa-eye-slash');
    }
    document.querySelector('[name="telefono"]').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9\-\(\)\+]/g, '');
    });
    </script>
</body>
</html>
