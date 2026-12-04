<?php
require_once 'config/Database.php';

class Pedido {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function crearPedido($usuarioId, $total, $direccion, $telefono, $metodoPago, $carrito) {
        try {
            $this->db->beginTransaction();
            
            // Check stock
            foreach ($carrito as $item) {
                $stmt = $this->db->prepare("SELECT cantidad FROM productos WHERE id = ?");
                $stmt->execute([$item['id']]);
                $stock = $stmt->fetchColumn();
                if ($stock < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para: " . $item['nombre']);
                }
            }
            
            // Insert pedido
            $stmt = $this->db->prepare("INSERT INTO pedidos (usuario_id, fecha, total, direccion, telefono, metodo_pago, estado) VALUES (?, NOW(), ?, ?, ?, ?, 'pendiente')");
            $stmt->execute([$usuarioId, $total, $direccion, $telefono, $metodoPago]);
            $pedidoId = $this->db->lastInsertId();
            
            $stmtDetalle = $this->db->prepare("INSERT INTO pedido_productos (pedido_id, producto_id, cantidad, precio) VALUES (?, ?, ?, ?)");
            $stmtUpdate = $this->db->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id = ?");
            
            foreach ($carrito as $item) {
                $stmtDetalle->execute([$pedidoId, $item['id'], $item['cantidad'], $item['precio_final']]);
                $stmtUpdate->execute([$item['cantidad'], $item['id']]);
            }
            
            $this->db->commit();
            return $pedidoId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
