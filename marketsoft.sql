-- ============================================================
--  MARKETSOFT - Base de datos completa
--  Importar desde: Laragon > HeidiSQL
--  Host: 127.0.0.1  Puerto: 3306  Usuario: root  Contraseña: (vacía)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `pedido_productos`;
DROP TABLE IF EXISTS `descuentos`;
DROP TABLE IF EXISTS `pedidos`;
DROP TABLE IF EXISTS `productos`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE DATABASE IF NOT EXISTS `marketsoft`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `marketsoft`;

-- ============================================================
-- TABLA: usuarios
-- ============================================================
CREATE TABLE `usuarios` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`          VARCHAR(120) NOT NULL,
    `correo`          VARCHAR(180) NOT NULL UNIQUE,
    `telefono`        VARCHAR(30)  DEFAULT NULL,
    `direccion`       TEXT         DEFAULT NULL,
    `contrasena`      VARCHAR(255) NOT NULL,
    `rol`             ENUM('cliente','admin','trabajador') NOT NULL DEFAULT 'cliente',
    `fecha_registro`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLA: productos
-- ============================================================
CREATE TABLE `productos` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`      VARCHAR(200) NOT NULL,
    `descripcion` TEXT         DEFAULT NULL,
    `precio`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `costo`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `cantidad`    INT          NOT NULL DEFAULT 0,
    `categoria`   VARCHAR(100) NOT NULL,
    `imagen`      VARCHAR(300) DEFAULT 'img/productos/default.jpg',
    `activo`      TINYINT(1)   NOT NULL DEFAULT 1,
    `creado_en`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLA: descuentos
-- ============================================================
CREATE TABLE `descuentos` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`      VARCHAR(60)  NOT NULL,
    `valor`       DECIMAL(5,2) NOT NULL COMMENT 'Porcentaje de descuento (0-100)',
    `producto_id` INT UNSIGNED NOT NULL,
    `valido`      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `fk_descuentos_producto` (`producto_id`),
    CONSTRAINT `fk_descuentos_producto`
        FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLA: pedidos
-- ============================================================
CREATE TABLE `pedidos` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`  INT UNSIGNED NOT NULL,
    `fecha`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `total`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `direccion`   TEXT         DEFAULT NULL,
    `telefono`    VARCHAR(30)  DEFAULT NULL,
    `metodo_pago` VARCHAR(60)  DEFAULT NULL,
    `estado`      ENUM('pendiente','enviado','entregado','completado','cancelado')
                               NOT NULL DEFAULT 'pendiente',
    PRIMARY KEY (`id`),
    KEY `fk_pedidos_usuario` (`usuario_id`),
    CONSTRAINT `fk_pedidos_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLA: pedido_productos  (detalle de cada pedido)
-- ============================================================
CREATE TABLE `pedido_productos` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pedido_id`   INT UNSIGNED NOT NULL,
    `producto_id` INT UNSIGNED NOT NULL,
    `cantidad`    INT          NOT NULL DEFAULT 1,
    `precio`      DECIMAL(12,2) NOT NULL COMMENT 'Precio real cobrado (con descuento aplicado)',
    PRIMARY KEY (`id`),
    KEY `fk_pp_pedido`   (`pedido_id`),
    KEY `fk_pp_producto` (`producto_id`),
    CONSTRAINT `fk_pp_pedido`
        FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pp_producto`
        FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATOS INICIALES
-- ============================================================

-- ─── Usuarios ────────────────────────────────────────────────────────────────
-- Contraseña para ambos: "password"
INSERT INTO `usuarios` (`nombre`, `correo`, `telefono`, `direccion`, `contrasena`, `rol`) VALUES
('Administrador', 'admin@marketsoft.com', '809-000-0001', 'Oficina Central, Ciudad',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC.CLenta4c8/moF69Ey', 'admin'),
('Juan Trabajador','trabajador@marketsoft.com','809-000-0002','Sucursal Norte',           '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC.CLenta4c8/moF69Ey', 'trabajador'),
('María García',  'maria@example.com',    '809-123-4567', 'Calle Principal 45, Apt 2B', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC.CLenta4c8/moF69Ey', 'cliente');

-- ─── Productos de ejemplo ─────────────────────────────────────────────────────
INSERT INTO `productos` (`nombre`, `descripcion`, `precio`, `costo`, `cantidad`, `categoria`, `imagen`, `activo`) VALUES
-- Frutas y Verduras
('Manzanas Rojas',       'Manzanas frescas importadas, bolsa 2 kg',          2500, 1500, 80, 'Frutas y Verduras',   'img/productos/default.jpg', 1),
('Bananas',              'Bananas maduras de temporada, racimo',              1200,  700, 60, 'Frutas y Verduras',   'img/productos/default.jpg', 1),
('Tomates Cherry',       'Tomates cherry frescos, bandeja 500 g',             1800, 1000, 45, 'Frutas y Verduras',   'img/productos/default.jpg', 1),
('Lechuga Romana',       'Lechuga fresca hidropónica, unidad',                900,  500, 55, 'Frutas y Verduras',   'img/productos/default.jpg', 1),
('Zanahorias',           'Zanahorias frescas bolsa 1 kg',                    1100,  600, 70, 'Frutas y Verduras',   'img/productos/default.jpg', 1),
-- Carnes
('Pechuga de Pollo',     'Pechuga de pollo sin hueso, bandeja 1 kg',         6500, 4200, 30, 'Carnes',              'img/productos/default.jpg', 1),
('Carne Molida',         'Carne molida de res especial, 500 g',              5200, 3500, 25, 'Carnes',              'img/productos/default.jpg', 1),
('Chuleta de Cerdo',     'Chuleta de cerdo ahumada, unidad aprox 300 g',     4800, 3200, 20, 'Carnes',              'img/productos/default.jpg', 1),
-- Lácteos
('Leche Entera',         'Leche entera pasteurizada, caja 1 litro',          2200, 1400, 100,'Lácteos',             'img/productos/default.jpg', 1),
('Queso Blanco',         'Queso blanco criollo artesanal, 400 g',            3800, 2500, 40, 'Lácteos',             'img/productos/default.jpg', 1),
('Yogur Natural',        'Yogur natural sin azúcar, vasito 200 g',           1500,  900, 60, 'Lácteos',             'img/productos/default.jpg', 1),
-- Bebidas
('Agua Mineral 1.5L',    'Agua mineral sin gas, botella 1.5 litros',         1000,  600, 120,'Bebidas',             'img/productos/default.jpg', 1),
('Jugo de Naranja 1L',   'Jugo de naranja 100% natural, botella 1 litro',   3200, 2000, 50, 'Bebidas',             'img/productos/default.jpg', 1),
('Refresco Cola 2L',     'Refresco de cola familiar, botella 2 litros',      2800, 1700, 80, 'Bebidas',             'img/productos/default.jpg', 1),
-- Panadería
('Pan Integral',         'Pan de molde integral, paquete 500 g',             2400, 1500, 35, 'Panadería',           'img/productos/default.jpg', 1),
('Croissants x6',        'Croissants de mantequilla, paquete 6 unidades',    3500, 2200, 25, 'Panadería',           'img/productos/default.jpg', 1),
-- Abarrotes
('Arroz Blanco 2 kg',    'Arroz blanco de grano largo, bolsa 2 kg',          3600, 2200, 90, 'Abarrotes',           'img/productos/default.jpg', 1),
('Aceite Vegetal 1L',    'Aceite vegetal refinado, botella 1 litro',         4200, 2800, 65, 'Abarrotes',           'img/productos/default.jpg', 1),
('Pasta Espagueti 500g', 'Pasta espagueti de sémola, paquete 500 g',         2000, 1200, 75, 'Abarrotes',           'img/productos/default.jpg', 1),
('Azúcar Refinada 1 kg','Azúcar blanca refinada, bolsa 1 kg',               2300, 1400, 80, 'Abarrotes',           'img/productos/default.jpg', 1),
-- Limpieza y Hogar
('Detergente 1 kg',      'Detergente en polvo multiusos, bolsa 1 kg',        4500, 2900, 50, 'Limpieza y Hogar',    'img/productos/default.jpg', 1),
('Jabón de Trastes',     'Jabón líquido lavatrastes, botella 500 ml',        2600, 1600, 55, 'Limpieza y Hogar',    'img/productos/default.jpg', 1),
('Papel Higiénico x4',  'Papel higiénico doble hoja, paquete 4 rollos',     3200, 2000, 60, 'Limpieza y Hogar',    'img/productos/default.jpg', 1);

-- ─── Descuento de ejemplo ─────────────────────────────────────────────────────
INSERT INTO `descuentos` (`codigo`, `valor`, `producto_id`, `valido`) VALUES
('DESC10', 10.00, 1, 1),
('LECHE15', 15.00, 9, 1);

-- ============================================================
--  FIN DEL SCRIPT
-- ============================================================
