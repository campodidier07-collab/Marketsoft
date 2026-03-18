<?php
require_once 'includes/db.php';

echo "<h3>Verificando conexión...</h3>";

try {
    // Verificar tablas
    $tablas = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p style='color:green'>✅ Conexión exitosa a la BD <b>marketsoft</b></p>";
    echo "<p>Tablas encontradas: <b>" . implode(', ', $tablas) . "</b></p>";

    // Verificar usuarios
    $usuarios = $pdo->query("SELECT id, nombre, correo, rol FROM usuarios")->fetchAll();
    echo "<p>Usuarios registrados: <b>" . count($usuarios) . "</b></p>";
    foreach ($usuarios as $u) {
        echo "- [{$u['rol']}] {$u['nombre']} ({$u['correo']})<br>";
    }

    // Verificar productos
    $total = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    echo "<p>Productos en BD: <b>$total</b></p>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
