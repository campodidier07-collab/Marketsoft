<?php
require_once 'config/Database.php';

class Producto {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getDescuentosActivos() {
        $descuentos = [];
        $stmt = $this->db->query("SELECT * FROM descuentos WHERE valido = 1");
        while ($row = $stmt->fetch()) {
            $descuentos[$row['producto_id']] = $row;
        }
        return $descuentos;
    }

    public function getAllProductos() {
        $stmt = $this->db->query("SELECT * FROM productos ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function getProductosFiltrados($categoria = '', $buscar = '') {
        $query = "SELECT * FROM productos WHERE cantidad > 0";
        $params = [];

        if (!empty($categoria)) {
            $query .= " AND categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        if (!empty(trim($buscar))) {
            $query .= " AND (nombre LIKE :buscar OR descripcion LIKE :buscar)";
            $params[':buscar'] = '%' . trim($buscar) . '%';
        }

        $query .= " ORDER BY id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getImgPorProducto() {
        return [
            'Manzanas Rojas'   => 'img/manzana.jpg',
            'Pechuga de Pollo' => 'img/pollo.jpg',
            'Leche Entera'     => 'img/leche.jpg',
            'Yogur Natural'    => 'img/Yogurt.jpg',
            'Huevos'           => 'img/huevos.jpg',
        ];
    }

    public function getImgPorCategoria() {
        return [
            'Frutas y Verduras' => 'img/verduras.jpg',
            'Carnes'            => 'img/Carnesfrescas.jpg',
            'Lácteos'           => 'img/lacteos.jpg',
            'Bebidas'           => 'img/bebidas.jpg',
            'Panadería'         => 'img/pan.jpg',
            'Abarrotes'         => 'img/abarrotes.jpg',
            'Limpieza y Hogar'  => 'img/aseo.jpg',
            'Cereales'          => 'img/cereal.jpg',
        ];
    }
}
