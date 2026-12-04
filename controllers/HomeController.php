<?php
require_once 'models/Producto.php';

class HomeController {
    public function index() {
        $productoModel = new Producto();
        
        $descuentos = $productoModel->getDescuentosActivos();
        $imgPorProducto = $productoModel->getImgPorProducto();
        $imgPorCategoria = $productoModel->getImgPorCategoria();
        
        $categoria = isset($_GET['categoria']) ? $_GET['categoria'] : '';
        $buscar = isset($_GET['buscar']) ? $_GET['buscar'] : '';

        $productos = $productoModel->getProductosFiltrados($categoria, $buscar);
        
        require_once 'views/home/index.php';
    }
}
