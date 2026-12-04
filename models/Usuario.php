<?php
require_once 'config/Database.php';

class Usuario {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getUsuarioPorCorreo($correo) {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE correo = ?");
        $stmt->execute([$correo]);
        return $stmt->fetch();
    }

    public function crearUsuario($nombre, $correo, $telefono, $direccion, $contrasenaHash) {
        $stmt = $this->db->prepare("INSERT INTO usuarios (nombre, correo, telefono, direccion, contrasena) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$nombre, $correo, $telefono, $direccion, $contrasenaHash]);
    }
}
