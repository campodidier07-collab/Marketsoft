<?php
session_start();
include 'includes/db.php';

$descuentos = [];
$stmt = $pdo->query("SELECT * FROM descuentos WHERE valido = 1");
while ($row = $stmt->fetch()) {
    $descuentos[$row['producto_id']] = $row;
}

$imgPorProducto = [
    'Manzanas Rojas'   => 'img/manzana.jpg',
    'Pechuga de Pollo' => 'img/pollo.jpg',
    'Leche Entera'     => 'img/leche.jpg',
    'Yogur Natural'    => 'img/Yogurt.jpg',
    'Huevos'           => 'img/huevos.jpg',
];
$imgPorCategoria = [
    'Frutas y Verduras' => 'img/verduras.jpg',
    'Carnes'            => 'img/Carnesfrescas.jpg',
    'Lácteos'           => 'img/lacteos.jpg',
    'Bebidas'           => 'img/bebidas.jpg',
    'Panadería'         => 'img/pan.jpg',
    'Abarrotes'         => 'img/abarrotes.jpg',
    'Limpieza y Hogar'  => 'img/aseo.jpg',
    'Cereales'          => 'img/cereal.jpg',
];

function getProductImg($producto, $imgPorProducto, $imgPorCategoria) {
    if (!empty($producto['imagen']) && $producto['imagen'] !== 'img/productos/default.jpg') {
        return $producto['imagen'];
    }
    
    if (isset($imgPorProducto[$producto['nombre']])) return $imgPorProducto[$producto['nombre']];
    if (isset($imgPorCategoria[$producto['categoria']])) return $imgPorCategoria[$producto['categoria']];
    return 'img/supermercado.jpg';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MARKETSOFT - Supermercado Online</title>
    <link rel="icon" type="image/svg+xml" href="img/favicon.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #f4f6fb; }

        /* NAVBAR */
        .navbar {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            padding: 14px 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .navbar-brand {
            font-size: 1.6rem;
            font-weight: 800;
            color: #fff !important;
            letter-spacing: 1px;
        }
        .navbar-brand span { color: #e94560; }
        .nav-link { color: rgba(255,255,255,0.85) !important; font-weight: 500; transition: color 0.2s; }
        .nav-link:hover { color: #e94560 !important; }
        .cart-icon { position: relative; }
        .cart-count {
            position: absolute; top: -6px; right: -10px;
            background: #e94560; color: #fff;
            border-radius: 50%; width: 20px; height: 20px;
            font-size: 0.7rem; display: flex; align-items: center; justify-content: center;
            font-weight: 700;
        }

        /* HERO */
        .hero-section {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 40%, #0f3460 100%);
            min-height: 520px;
            display: flex; align-items: center;
            position: relative; overflow: hidden;
        }
        .hero-section::before {
            content: '';
            position: absolute; inset: 0;
            background: url('img/supermercado.jpg') center/cover no-repeat;
            opacity: 0.18;
        }
        .hero-content { position: relative; z-index: 1; }
        .hero-section h1 {
            font-size: 3.2rem; font-weight: 800;
            color: #fff; line-height: 1.2;
        }
        .hero-section h1 span { color: #e94560; }
        .hero-section p { color: rgba(255,255,255,0.8); font-size: 1.2rem; }
        .hero-badges .badge {
            font-size: 0.9rem; padding: 8px 16px; border-radius: 30px;
            font-weight: 500; margin: 4px;
        }
        .search-wrap {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 50px; padding: 6px;
            display: flex; max-width: 560px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .search-wrap input {
            background: transparent; border: none; outline: none;
            color: #fff; padding: 10px 20px; flex: 1; font-size: 1rem;
        }
        .search-wrap input::placeholder { color: rgba(255,255,255,0.6); }
        .search-wrap button {
            background: #e94560; border: none; color: #fff;
            border-radius: 40px; padding: 10px 28px;
            font-weight: 600; transition: background 0.2s;
        }
        .search-wrap button:hover { background: #c73652; }
        .hero-img-col img {
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            max-height: 340px; object-fit: cover; width: 100%;
        }

        /* STATS BAR */
        .stats-bar {
            background: #fff;
            box-shadow: 0 4px 20px rgba(0,0,0,0.07);
            padding: 20px 0;
        }
        .stat-item { text-align: center; }
        .stat-item .num { font-size: 1.8rem; font-weight: 800; color: #0f3460; }
        .stat-item .lbl { font-size: 0.85rem; color: #888; font-weight: 500; }
        .stat-item .icon { font-size: 1.6rem; color: #e94560; margin-bottom: 4px; }

        /* SECTION TITLES */
        .section-title { font-size: 1.8rem; font-weight: 700; color: #1a1a2e; }
        .section-title span { color: #e94560; }
        .section-divider {
            width: 60px; height: 4px;
            background: linear-gradient(90deg, #e94560, #0f3460);
            border-radius: 2px; margin: 8px 0 24px 0;
        }

        /* CATEGORIES */
        .categories-scroll {
            display: flex; gap: 16px; overflow-x: auto;
            padding-bottom: 12px; scrollbar-width: thin;
        }
        .cat-card {
            flex: 0 0 160px; border-radius: 16px; overflow: hidden;
            background: #fff; box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none; color: inherit;
        }
        .cat-card:hover { transform: translateY(-6px); box-shadow: 0 12px 32px rgba(15,52,96,0.18); }
        .cat-card img { width: 100%; height: 110px; object-fit: cover; }
        .cat-card .cat-name {
            padding: 12px 8px; text-align: center;
            font-weight: 600; font-size: 0.9rem; color: #1a1a2e;
        }
        .cat-card.active-cat { border: 2px solid #e94560; }
        .cat-card.active-cat .cat-name { color: #e94560; }

        /* PRODUCT CARDS */
        .product-card {
            background: #fff; border-radius: 18px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.07);
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden; border: none; height: 100%;
        }
        .product-card:hover { transform: translateY(-6px); box-shadow: 0 12px 36px rgba(15,52,96,0.15); }
        .product-img-wrap { position: relative; overflow: hidden; }
        .product-img-wrap img {
            width: 100%; height: 200px; object-fit: cover;
            transition: transform 0.3s;
        }
        .product-card:hover .product-img-wrap img { transform: scale(1.05); }
        .badge-discount {
            position: absolute; top: 12px; left: 12px;
            background: #e94560; color: #fff;
            font-weight: 700; border-radius: 8px;
            padding: 5px 12px; font-size: 0.85rem;
        }
        .badge-new {
            position: absolute; top: 12px; right: 12px;
            background: #0f3460; color: #fff;
            font-weight: 600; border-radius: 8px;
            padding: 5px 10px; font-size: 0.75rem;
        }
        .product-body { padding: 16px; }
        .product-body h5 { font-weight: 700; font-size: 1rem; color: #1a1a2e; margin-bottom: 4px; }
        .product-cat { font-size: 0.78rem; color: #888; margin-bottom: 8px; }
        .price-original { text-decoration: line-through; color: #aaa; font-size: 0.9rem; }
        .price-final { font-size: 1.3rem; font-weight: 800; color: #e94560; }
        .price-normal { font-size: 1.3rem; font-weight: 800; color: #0f3460; }
        .stock-low { color: #e74c3c; font-size: 0.8rem; font-weight: 600; }
        .stock-ok { color: #27ae60; font-size: 0.8rem; font-weight: 600; }
        .qty-group { display: flex; align-items: center; gap: 6px; margin-bottom: 10px; }
        .qty-group button {
            width: 32px; height: 32px; border-radius: 8px;
            border: 1px solid #ddd; background: #f4f6fb;
            font-weight: 700; cursor: pointer; transition: background 0.15s;
        }
        .qty-group button:hover { background: #e94560; color: #fff; border-color: #e94560; }
        .qty-group input {
            width: 50px; text-align: center; border: 1px solid #ddd;
            border-radius: 8px; padding: 4px; font-weight: 600;
        }
        .btn-add {
            background: linear-gradient(135deg, #e94560, #c73652);
            color: #fff; border: none; border-radius: 10px;
            padding: 10px; font-weight: 600; width: 100%;
            transition: opacity 0.2s; font-size: 0.95rem;
        }
        .btn-add:hover { opacity: 0.88; color: #fff; }
        .btn-login-buy {
            background: linear-gradient(135deg, #0f3460, #16213e);
            color: #fff; border: none; border-radius: 10px;
            padding: 10px; font-weight: 600; width: 100%;
            font-size: 0.95rem; text-decoration: none;
            display: block; text-align: center; transition: opacity 0.2s;
        }
        .btn-login-buy:hover { opacity: 0.85; color: #fff; }

        /* PROMO BANNER */
        .promo-banner {
            background: linear-gradient(135deg, #e94560 0%, #c73652 100%);
            border-radius: 20px; padding: 40px;
            color: #fff; position: relative; overflow: hidden;
        }
        .promo-banner::after {
            content: ''; position: absolute;
            right: -40px; top: -40px;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
        }
        .promo-banner h2 { font-weight: 800; font-size: 2rem; }
        .promo-banner .btn-promo {
            background: #fff; color: #e94560;
            border-radius: 30px; padding: 12px 32px;
            font-weight: 700; border: none; transition: transform 0.2s;
        }
        .promo-banner .btn-promo:hover { transform: scale(1.05); }

        /* FOOTER */
        .footer {
            background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%);
            color: #fff; padding: 50px 0 24px;
        }
        .footer h5 { font-weight: 700; margin-bottom: 18px; color: #fff; }
        .footer p, .footer li { color: rgba(255,255,255,0.75); font-size: 0.9rem; }
        .footer a { color: rgba(255,255,255,0.75); text-decoration: none; transition: color 0.2s; }
        .footer a:hover { color: #e94560; }
        .footer-social a {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; border-radius: 50%;
            background: rgba(255,255,255,0.1); color: #fff;
            margin-right: 8px; transition: background 0.2s;
        }
        .footer-social a:hover { background: #e94560; }
        .footer-divider { border-color: rgba(255,255,255,0.15); }

        @media (max-width: 768px) {
            .hero-section h1 { font-size: 2rem; }
            .hero-img-col { display: none; }
            .product-img-wrap img { height: 150px; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-shopping-basket me-2"></i>MARKET<span>SOFT</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-3">
                <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="#categorias">Categorías</a></li>
                <li class="nav-item"><a class="nav-link" href="#productos">Productos</a></li>
                <li class="nav-item"><a class="nav-link" href="#contacto">Contacto</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item me-2">
                    <a class="nav-link cart-icon" href="carrito.php">
                        <i class="fas fa-shopping-cart fa-lg"></i>
                        <span class="cart-count" id="cart-count"><?= isset($_SESSION['carrito']) ? array_sum(array_column($_SESSION['carrito'], 'cantidad')) : 0 ?></span>
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['user_name']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user-edit me-2"></i>Mi Perfil</a></li>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Panel Admin</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a></li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="btn btn-sm ms-2" href="login/login.php" style="background:#e94560;color:#fff;border-radius:20px;padding:8px 20px;font-weight:600;">
                        <i class="fas fa-sign-in-alt me-1"></i>Iniciar Sesión
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero-section" id="inicio">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 hero-content">
                <div class="hero-badges mb-3">
                    <span class="badge" style="background:rgba(233,69,96,0.2);color:#e94560;border:1px solid #e94560;">
                        <i class="fas fa-bolt me-1"></i>Envío Rápido
                    </span>
                    <span class="badge" style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-leaf me-1"></i>Productos Frescos
                    </span>
                </div>
                <h1>Tu Supermercado<br><span>Online</span> de Confianza</h1>
                <p class="mt-3 mb-4">Los mejores productos frescos, abarrotes y más, directo a tu puerta con los mejores precios.</p>
                <form class="search-wrap mb-4" method="get" action="#productos">
                    <input type="text" name="buscar" placeholder="¿Qué estás buscando hoy?" value="<?= isset($_GET['buscar']) ? htmlspecialchars($_GET['buscar']) : '' ?>">
                    <button type="submit"><i class="fas fa-search me-1"></i>Buscar</button>
                </form>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="#productos" class="btn" style="background:#e94560;color:#fff;border-radius:30px;padding:12px 28px;font-weight:600;">
                        <i class="fas fa-shopping-bag me-2"></i>Ver Productos
                    </a>
                    <a href="#categorias" class="btn" style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.3);border-radius:30px;padding:12px 28px;font-weight:600;">
                        <i class="fas fa-th-large me-2"></i>Categorías
                    </a>
                </div>
            </div>
            <div class="col-lg-6 hero-img-col ps-5">
                <img src="img/supermercado.jpg" alt="Supermercado Marketsoft" class="img-fluid">
            </div>
        </div>
    </div>
</section>

<!-- STATS BAR -->
<div class="stats-bar">
    <div class="container">
        <div class="row text-center">
            <div class="col-6 col-md-3 stat-item">
                <div class="icon"><i class="fas fa-box-open"></i></div>
                <div class="num">500+</div>
                <div class="lbl">Productos</div>
            </div>
            <div class="col-6 col-md-3 stat-item">
                <div class="icon"><i class="fas fa-users"></i></div>
                <div class="num">2K+</div>
                <div class="lbl">Clientes</div>
            </div>
            <div class="col-6 col-md-3 stat-item">
                <div class="icon"><i class="fas fa-truck"></i></div>
                <div class="num">24h</div>
                <div class="lbl">Entrega</div>
            </div>
            <div class="col-6 col-md-3 stat-item">
                <div class="icon"><i class="fas fa-star"></i></div>
                <div class="num">4.9</div>
                <div class="lbl">Calificación</div>
            </div>
        </div>
    </div>
</div>


<!-- MAIN CONTENT -->
<div class="container py-5">

    <!-- CATEGORIES -->
    <section class="mb-5" id="categorias">
        <div class="section-title">Nuestras <span>Categorías</span></div>
        <div class="section-divider"></div>
        <?php $catActiva = isset($_GET['categoria']) ? $_GET['categoria'] : ''; ?>
        <div class="categories-scroll">
            <?php
            $cats = [
                ['nombre'=>'Frutas y Verduras','img'=>'img/verduras.jpg'],
                ['nombre'=>'Carnes',            'img'=>'img/Carnesfrescas.jpg'],
                ['nombre'=>'Lácteos',           'img'=>'img/lacteos.jpg'],
                ['nombre'=>'Bebidas',           'img'=>'img/bebidas.jpg'],
                ['nombre'=>'Panadería',         'img'=>'img/pan.jpg'],
                ['nombre'=>'Abarrotes',         'img'=>'img/abarrotes.jpg'],
                ['nombre'=>'Limpieza y Hogar',  'img'=>'img/aseo.jpg'],
                ['nombre'=>'Cereales',          'img'=>'img/cereal.jpg'],
            ];
            foreach ($cats as $c):
                $isActive = ($catActiva === $c['nombre']) ? 'active-cat' : '';
            ?>
            <a href="?categoria=<?= urlencode($c['nombre']) ?>#categorias" class="cat-card <?= $isActive ?>">
                <img src="<?= $c['img'] ?>" alt="<?= htmlspecialchars($c['nombre']) ?>">
                <div class="cat-name"><?= htmlspecialchars($c['nombre']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php if ($catActiva): ?>
        <div class="mt-3">
            <a href="index.php#productos" class="btn btn-sm" style="background:#f4f6fb;color:#1a1a2e;border:1px solid #ddd;border-radius:20px;">
                <i class="fas fa-times me-1"></i>Limpiar filtro: <?= htmlspecialchars($catActiva) ?>
            </a>
        </div>
        <?php endif; ?>
    </section>

    <!-- PROMO BANNER -->
    <?php if (!isset($_GET['categoria']) && !isset($_GET['buscar'])): ?>
    <section class="mb-5">
        <div class="promo-banner">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <p class="mb-1" style="opacity:0.8;font-size:0.9rem;"><i class="fas fa-bolt me-1"></i>OFERTA ESPECIAL</p>
                    <h2>Hasta 30% de descuento<br>en productos seleccionados</h2>
                    <p style="opacity:0.85;">Aprovecha nuestras ofertas exclusivas en frutas, verduras y más productos frescos.</p>
                    <a href="#productos" class="btn btn-promo mt-2">Ver Ofertas <i class="fas fa-arrow-right ms-2"></i></a>
                </div>
                <div class="col-md-5 text-end d-none d-md-block">
                    <img src="img/manzana.jpg" alt="Oferta" style="height:160px;object-fit:cover;border-radius:16px;opacity:0.85;">
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- PRODUCTS -->
    <section class="mb-5" id="productos">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <div class="section-title">
                    <?php if ($catActiva): ?>
                        <span><?= htmlspecialchars($catActiva) ?></span>
                    <?php elseif (isset($_GET['buscar']) && trim($_GET['buscar'])): ?>
                        Resultados para "<span><?= htmlspecialchars(trim($_GET['buscar'])) ?></span>"
                    <?php else: ?>
                        Todos los <span>Productos</span>
                    <?php endif; ?>
                </div>
                <div class="section-divider"></div>
            </div>
        </div>
        <div class="row g-4">
        <?php
        $where = "WHERE cantidad > 0";
        if ($catActiva) {
            $where .= " AND categoria = " . $pdo->quote($catActiva);
        }
        if (isset($_GET['buscar']) && trim($_GET['buscar']) !== '') {
            $b = '%' . trim($_GET['buscar']) . '%';
            $where .= " AND (nombre LIKE " . $pdo->quote($b) . " OR descripcion LIKE " . $pdo->quote($b) . ")";
        }
        $stmt = $pdo->query("SELECT * FROM productos $where ORDER BY id DESC");
        $count = 0;
        while ($producto = $stmt->fetch()):
            $count++;
            $tieneDesc = isset($descuentos[$producto['id']]);
            $desc = $tieneDesc ? $descuentos[$producto['id']] : null;
            $precioFinal = $tieneDesc ? $producto['precio'] * (1 - $desc['valor']/100) : $producto['precio'];
            $imgSrc = getProductImg($producto, $imgPorProducto, $imgPorCategoria);
        ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="product-card">
                <div class="product-img-wrap">
                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>">
                    <?php if ($tieneDesc): ?>
                        <span class="badge-discount">-<?= $desc['valor'] ?>%</span>
                    <?php endif; ?>
                    <?php if ($count <= 4 && !$catActiva): ?>
                        <span class="badge-new">NUEVO</span>
                    <?php endif; ?>
                </div>
                <div class="product-body">
                    <div class="product-cat"><i class="fas fa-tag me-1"></i><?= htmlspecialchars($producto['categoria']) ?></div>
                    <h5><?= htmlspecialchars($producto['nombre']) ?></h5>
                    <p class="small text-muted mb-2" style="font-size:0.8rem;"><?= htmlspecialchars(mb_substr($producto['descripcion'], 0, 60)) ?>...</p>
                    <div class="mb-2">
                        <?php if ($tieneDesc): ?>
                            <span class="price-original">$<?= number_format($producto['precio'], 0, ',', '.') ?></span><br>
                            <span class="price-final">$<?= number_format($precioFinal, 0, ',', '.') ?></span>
                        <?php else: ?>
                            <span class="price-normal">$<?= number_format($producto['precio'], 0, ',', '.') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="mb-2">
                        <?php if ($producto['cantidad'] < 10): ?>
                            <span class="stock-low"><i class="fas fa-exclamation-circle me-1"></i>Solo <?= $producto['cantidad'] ?> disponibles</span>
                        <?php else: ?>
                            <span class="stock-ok"><i class="fas fa-check-circle me-1"></i>En stock</span>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="qty-group">
                        <button type="button" onclick="cambiarCantidad(<?= $producto['id'] ?>, -1)">-</button>
                        <input type="number" id="cantidad_<?= $producto['id'] ?>" value="1" min="1" max="<?= $producto['cantidad'] ?>">
                        <button type="button" onclick="cambiarCantidad(<?= $producto['id'] ?>, 1)">+</button>
                    </div>
                    <button class="btn-add" onclick="agregarAlCarrito(<?= $producto['id'] ?>)">
                        <i class="fas fa-cart-plus me-2"></i>Agregar al Carrito
                    </button>
                    <?php else: ?>
                    <a href="login/login.php" class="btn-login-buy">
                        <i class="fas fa-sign-in-alt me-2"></i>Inicia sesión para comprar
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php if ($count === 0): ?>
        <div class="col-12 text-center py-5">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No se encontraron productos</h4>
            <a href="index.php" class="btn mt-3" style="background:#e94560;color:#fff;border-radius:20px;padding:10px 24px;">Ver todos los productos</a>
        </div>
        <?php endif; ?>
        </div>
    </section>

    <!-- FEATURES ROW -->
    <section class="mb-5">
        <div class="row g-4">
            <div class="col-md-3 col-6">
                <div class="text-center p-4 bg-white rounded-4 shadow-sm h-100">
                    <i class="fas fa-truck fa-2x mb-3" style="color:#e94560;"></i>
                    <h6 class="fw-700">Envío Rápido</h6>
                    <p class="small text-muted mb-0">Entrega en 24 horas</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="text-center p-4 bg-white rounded-4 shadow-sm h-100">
                    <i class="fas fa-shield-alt fa-2x mb-3" style="color:#0f3460;"></i>
                    <h6 class="fw-700">Pago Seguro</h6>
                    <p class="small text-muted mb-0">100% protegido</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="text-center p-4 bg-white rounded-4 shadow-sm h-100">
                    <i class="fas fa-leaf fa-2x mb-3" style="color:#27ae60;"></i>
                    <h6 class="fw-700">Productos Frescos</h6>
                    <p class="small text-muted mb-0">Calidad garantizada</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="text-center p-4 bg-white rounded-4 shadow-sm h-100">
                    <i class="fas fa-headset fa-2x mb-3" style="color:#f39c12;"></i>
                    <h6 class="fw-700">Soporte 24/7</h6>
                    <p class="small text-muted mb-0">Siempre disponibles</p>
                </div>
            </div>
        </div>
    </section>

</div>


<!-- FOOTER -->
<footer class="footer" id="contacto">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h5><i class="fas fa-shopping-basket me-2"></i>MARKET<span style="color:#e94560;">SOFT</span></h5>
                <p>Tu supermercado online de confianza. Productos frescos, mejores precios y entrega rápida.</p>
                <div class="footer-social mt-3">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
            <div class="col-md-2">
                <h5>Navegación</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php"><i class="fas fa-chevron-right me-1" style="font-size:0.7rem;color:#e94560;"></i>Inicio</a></li>
                    <li class="mb-2"><a href="#productos"><i class="fas fa-chevron-right me-1" style="font-size:0.7rem;color:#e94560;"></i>Productos</a></li>
                    <li class="mb-2"><a href="#categorias"><i class="fas fa-chevron-right me-1" style="font-size:0.7rem;color:#e94560;"></i>Categorías</a></li>
                    <li class="mb-2"><a href="carrito.php"><i class="fas fa-chevron-right me-1" style="font-size:0.7rem;color:#e94560;"></i>Carrito</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h5>Categorías</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="?categoria=Frutas%20y%20Verduras">Frutas y Verduras</a></li>
                    <li class="mb-2"><a href="?categoria=Carnes">Carnes</a></li>
                    <li class="mb-2"><a href="?categoria=Lácteos">Lácteos</a></li>
                    <li class="mb-2"><a href="?categoria=Bebidas">Bebidas</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h5>Contacto</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-map-marker-alt me-2" style="color:#e94560;"></i>Av. Principal 123, Ciudad</li>
                    <li class="mb-2"><i class="fas fa-phone me-2" style="color:#e94560;"></i>(123) 456-7890</li>
                    <li class="mb-2"><i class="fas fa-envelope me-2" style="color:#e94560;"></i>info@marketsoft.com</li>
                    <li class="mb-2"><i class="fas fa-clock me-2" style="color:#e94560;"></i>Lun - Dom: 8am - 10pm</li>
                </ul>
            </div>
        </div>
        <hr class="footer-divider my-4">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start">
                <p class="mb-0" style="font-size:0.85rem;color:rgba(255,255,255,0.6);">&copy; 2025 MARKETSOFT. Todos los derechos reservados.</p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <a href="#" class="me-3" style="font-size:0.85rem;">Términos y Condiciones</a>
                <a href="#" style="font-size:0.85rem;">Política de Privacidad</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cambiarCantidad(id, delta) {
    const input = document.getElementById('cantidad_' + id);
    if (!input) return;
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    if (input.max && val > parseInt(input.max)) val = parseInt(input.max);
    input.value = val;
}

function agregarAlCarrito(productoId) {
    const input = document.getElementById('cantidad_' + productoId);
    let cantidad = input ? parseInt(input.value) : 1;
    if (isNaN(cantidad) || cantidad < 1) cantidad = 1;

    const btn = event.currentTarget;
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Agregando...';
    btn.disabled = true;

    fetch('ajax_carrito.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=agregar&producto_id=' + productoId + '&cantidad=' + cantidad
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('cart-count').textContent = data.data.total_items;
            mostrarToast('Producto agregado al carrito', 'success');
            if (input) input.value = 1;
        } else {
            mostrarToast(data.message || 'Error al agregar', 'danger');
        }
    })
    .catch(() => mostrarToast('Error de conexión', 'danger'))
    .finally(() => { btn.innerHTML = orig; btn.disabled = false; });
}

function mostrarToast(msg, tipo) {
    const t = document.createElement('div');
    t.className = `alert alert-${tipo} alert-dismissible fade show position-fixed shadow`;
    t.style.cssText = 'top:80px;right:20px;z-index:9999;min-width:280px;border-radius:12px;';
    t.innerHTML = `<i class="fas fa-${tipo==='success'?'check-circle':'exclamation-circle'} me-2"></i>${msg}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3000);
}

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
    });
});

<?php if (isset($_SESSION['user_id'])): ?>
fetch('ajax_carrito.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=obtener_info'
}).then(r => r.json()).then(data => {
    if (data.total_items !== undefined)
        document.getElementById('cart-count').textContent = data.total_items;
}).catch(() => {});
<?php endif; ?>
</script>
</body>
</html>
