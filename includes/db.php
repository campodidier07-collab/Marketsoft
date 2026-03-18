<?php
// ── Conexión a MySQL (Laragon / HeidiSQL) ──────────────────
// Host: 127.0.0.1  Puerto: 3306  Usuario: root  Contraseña: (vacía)
$host    = '127.0.0.1';
$port    = '3320';
$db      = 'marketsoft';
$user    = 'root';
$pass    = '';          // Laragon usa root sin contraseña por defecto
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Muestra el error solo en desarrollo — quitar en producción
    die('<b>Error de conexión:</b> ' . $e->getMessage());
}
?>
