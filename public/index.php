<?php
session_start();

// Cambiar el directorio de trabajo a la raíz del proyecto para que los includes funcionen
chdir(__DIR__ . '/../');

require_once 'config/Database.php';

// Enrutador Simple (Front Controller)
$controllerName = isset($_GET['controller']) ? $_GET['controller'] : 'home';
$actionName = isset($_GET['action']) ? $_GET['action'] : 'index';

$controllerClass = ucfirst($controllerName) . 'Controller';
$controllerFile = 'controllers/' . $controllerClass . '.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    $controller = new $controllerClass();
    
    if (method_exists($controller, $actionName)) {
        $controller->$actionName();
    } else {
        die("Error: La acción '{$actionName}' no existe en el controlador '{$controllerClass}'.");
    }
} else {
    // Fallback: si no encuentra el controlador.
    die("Error: El controlador '{$controllerClass}' no fue encontrado.");
}
?>
