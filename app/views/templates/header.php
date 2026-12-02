<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Venta de repuestos, accesorios y servicio técnico y electrónico especializado para equipos digitales: monitores, tv, tablets, celulares, computadoras, portátiles y mucho más">
    <meta name="keywords" content="computadoras, laptops, Perú, Venezuela, servicio técnico, hardware">
    <meta name="author" content="<?php echo htmlspecialchars($pageName);?>">
    
    <link rel="icon" type="image/x-icon" href="/assets/uploads/logo/gruponet.webp">
    
    <link rel="preconnect" href="https://lh3.googleusercontent.com" crossorigin>
    <link rel="dns-prefetch" href="https://lh3.googleusercontent.com">
    
    <title><?php echo htmlspecialchars($pageName);?><?php echo isset($pageTitle) ? ' | ' . $pageTitle : ''; ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&family=Sora:wght@100..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css"></noscript>
    
    <link rel="stylesheet" href="/assets/css/swiper-bundle.min.css">
    
    <?php
    $vStyles  = @filemtime(ROOT_PATH . 'public/assets/css/styles.css') ?: time();
    $vLvr     = @filemtime(ROOT_PATH . 'public/assets/css/lvr.css') ?: time();
    ?>
    <link rel="stylesheet" href="/assets/css/styles.css?v=<?php echo $vStyles; ?>">
    <link rel="stylesheet" href="/assets/css/lvr.css?v=<?php echo $vLvr; ?>">

    <?php if (isset($sliderImages) && !empty($sliderImages)): 
        // Lógica para obtener el nombre de la versión pequeña/webp igual que en home.php
        $firstImg = $sliderImages[0];
        $nameWithoutExt = pathinfo($firstImg, PATHINFO_FILENAME);
        $preloadImg = 'small_' . $nameWithoutExt . '.webp';
    ?>
        <link rel="preload" as="image" href="/assets/uploads/home/slider/<?php echo rawurlencode($preloadImg); ?>" media="(max-width: 768px)">
        <link rel="preload" as="image" href="/assets/uploads/home/slider/<?php echo rawurlencode($firstImg); ?>" media="(min-width: 769px)">
    <?php endif; ?>

    

    <?php
    if (!function_exists('resolveDriveImg')) {
        function resolveDriveImg(?string $fileName, int $width = 400): string {
            if (empty($fileName)) return '/assets/uploads/products/default.jpg';

            if (strpos($fileName, 'http://') === 0 || strpos($fileName, 'https://') === 0) {
                // Extraer el FILE_ID sin importar si viene como lh3, uc?id= o /file/d/
                if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $fileName, $m) || preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $fileName, $m)) {
                    return 'https://lh3.googleusercontent.com/d/' . $m[1] . '=w' . $width . '-rw';
                }
                return $fileName;
            }
            return '/assets/uploads/products/' . rawurlencode($fileName);
        }
    }
    ?>
</head>

</head>
<body <?php echo !empty($_SESSION['web_user_id']) ? 'data-notif-mode="web"' : ''; ?>>

<div class="lvr-topbar"><p>Envíos a todo el país · Variedad de métodos de pago · Atención por WhatsApp</p></div>

<header class="main-header lvr-header" id="header">
    <div class="header-container">
        <div class="header-top">
            <?php $first = true; ?>
            <a href="/" class="header-logo">
                <img src="/assets/uploads/logo/<?php echo htmlspecialchars($logoImage); ?>"
                alt="<?php echo htmlspecialchars($copyrightText);?>"
                width="250" height="78"
                loading="<?php echo $first ? 'eager' : 'lazy'; ?>"
                <?php if($first) echo 'fetchpriority="high"'; ?>
                >
                <?php $first = false; ?>
            </a>

            <form class="header-search" method="GET" action="/productos">
                <input type="text" class="header-search__input" name="search" aria-label="Buscar productos" placeholder="Buscar productos, marcas y más..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                <button type="submit" class="header-search__button" aria-label="Buscar">
                    <i class='bx bx-search' aria-hidden="true"></i>
                </button>
            </form>

            <a class="lvr-header__wa" href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/\D+/', '', $contactPhone)); ?>?text=Hola equipo de Caroni 3D, tengo una consulta" target="_blank" rel="noopener"><i class='bx bxl-whatsapp' aria-hidden="true"></i><span>WhatsApp</span></a>

            <div class="header-mobile-toggle" id="mobile-menu-button">
                <i class='bx bx-menu' aria-hidden="true"></i>
            </div>
        </div>

        <div class="header-bottom" id="nav-menu">
            <nav class="header-nav">
                <ul class="nav-list">
                    <li class="nav-item nav-item--location">
                        <a href=<?php echo htmlspecialchars($locationLink); ?> target="_blank" style="text-align: right;">
                            <i class='bx bx-map' aria-hidden="true"></i>
                            <span>Estamos en:<br><b><?php echo htmlspecialchars($locationHeader); ?></b></span>
                        </a>
                    </li>
                    <li class="nav-item"><a href="/" class="nav-link">Inicio</a></li>
                    <li class="nav-item nav-item--dropdown">
                        <a href="#" class="nav-link" data-dropdown-toggle="categories-dropdown" aria-expanded="false" aria-haspopup="true">Categorías <i class='bx bx-chevron-down' aria-hidden="true"></i></a>
                        <div id="categories-dropdown" class="dropdown-menu">
                            <ul>
                                <?php if (!empty($headerCategories)): ?>
                                    <?php foreach ($headerCategories as $category): ?>
                                        <li><a href="/productos?search=&filter_choice=cat-<?php echo $category['id_category']; ?>&sort=name-asc"><?php echo htmlspecialchars(ucwords(strtolower($category['name']))); ?></a></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item"><a href="/productos?sort=name-asc" class="nav-link">Productos</a></li>
                    <li class="nav-item"><a href="/productos?type=new&sort=name-asc" class="nav-link">Recién llegados</a></li>
                    <li class="nav-item"><a href="/productos?type=offer&sort=name-asc" class="nav-link">Ofertas</a></li>
                    <li class="nav-item"><a href="https://caronicomputer.com" class="nav-link">Respuestos para tus equipos</a></li>
                </ul>
            </nav>

            <nav class="header-user-nav">
                <ul class="nav-list">
                    <li class="nav-item"><a href="/blog" class="nav-link">Blog</a></li>
                    <li class="nav-item"><a href="/nosotros" class="nav-link">Nosotros</a></li>
                    <!-- <li class="nav-item"><a href="/servicios" class="nav-link">Servicios</a></li> -->
                    <li class="nav-item"><a href="/envios" class="nav-link">Envíos</a></li>
                </ul>
            </nav>
        </div>
    </div>
</header>

<main class="main-content">