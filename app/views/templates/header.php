<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Venta de repuestos, accesorios y servicio técnico y electrónico especializado para equipos digitales: monitores, tv, tablets, celulares, computadoras, portátiles y mucho más">
    <meta name="keywords" content="computadoras, laptops, Perú, Venezuela, servicio técnico, hardware">
    <meta name="author" content="<?php echo htmlspecialchars($pageName);?>">
    
    <link rel="icon" type="image/x-icon" href="/assets/uploads/logo/gruponet.webp">
    
    <title><?php echo htmlspecialchars($pageName);?><?php echo isset($pageTitle) ? ' | ' . $pageTitle : ''; ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&family=Sora:wght@100..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css"></noscript>
    
    <link rel="stylesheet" href="/assets/css/swiper-bundle.min.css">
    <link rel="preconnect" href="https://lh3.googleusercontent.com" crossorigin>
    <link rel="dns-prefetch" href="https://lh3.googleusercontent.com">
    
    <?php
    $vStyles = @filemtime(ROOT_PATH . 'public/assets/css/styles.css') ?: time();
    $vLvr    = @filemtime(ROOT_PATH . 'public/assets/css/lvr.css') ?: time();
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
<?php
$webFavIds = [];
$webCartCount = 0;
$isWebLogged = !empty($_SESSION['web_user_id']);
if ($isWebLogged) {
    require_once ROOT_PATH . 'app/model/WebUser.php';
    $webDb = $GLOBALS['connection'] ?? ($this->db ?? null);
    if ($webDb) {
        $wuHeader     = new WebUser($webDb);
        $webFavIds    = $wuHeader->getFavoriteIds((int)$_SESSION['web_user_id']);
        $webCartCount = $wuHeader->getCartCount((int)$_SESSION['web_user_id']);
    }
} elseif (!empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
    $webCartCount = (int)array_sum($_SESSION['guest_cart']);
}
?>

<div class="lvr-topbar"><p>Envíos a todo el país · Variedad de métodos de pago · Atención por WhatsApp</p></div>

<header class="main-header lvr-header" id="header">
    <div class="header-container">
        <div class="header-top <?php echo $isWebLogged ? 'header-top--logged' : 'header-top--guest'; ?>">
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

            <!-- Botón de Usuario / Ingresar -->
            <div class="lvr-web-user-wrap">
                <?php if ($isWebLogged): ?>
                    <button type="button" class="lvr-web-user-trigger" id="web-profile-trigger" aria-expanded="false">
                        <img src="<?php echo !empty($_SESSION['web_user_avatar']) ? '/assets/uploads/web_users/' . rawurlencode($_SESSION['web_user_avatar']) : '/assets/uploads/users/default.jpg'; ?>"
                            alt="Perfil" class="lvr-web-user-avatar">
                        <span class="lvr-web-user-name"><?php echo htmlspecialchars($_SESSION['web_user_name'] ?? 'Mi Cuenta'); ?></span>
                        <i class='bx bx-chevron-down lvr-web-user-caret'></i>
                    </button>

                    <div class="lvr-web-profile-menu" id="web-profile-dropdown">
                        <a href="/mi-cuenta?tab=favoritos">
                            <i class='bx bxs-star' style="color:#f59e0b;"></i>
                            <span>Favoritos</span>
                            <?php if (!empty($webFavIds)): ?>
                                <span class="lvr-menu-pill"><?php echo count($webFavIds); ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="/mi-cuenta?tab=carrito">
                            <i class='bx bx-cart'></i>
                            <span>Carrito</span>
                            <span class="lvr-menu-pill js-cart-count" style="<?php echo $webCartCount > 0 ? '' : 'display:none;'; ?>">
                                <?php echo $webCartCount; ?>
                            </span>
                        </a>
                        <a href="/mi-cuenta?tab=notas">
                            <i class='bx bx-receipt'></i>
                            <span>Mis Notas de Recibo</span>
                        </a>
                        <a href="/mi-cuenta?tab=perfil">
                            <i class='bx bx-edit'></i>
                            <span>Editar perfil</span>
                        </a>
                        <div class="lvr-web-profile-divider"></div>
                        <a href="/salir" class="lvr-menu-logout">
                            <i class='bx bx-log-out'></i>
                            <span>Cerrar sesión</span>
                        </a>
                    </div>
                <?php else: ?>
                    <button type="button" class="lvr-web-user-trigger" onclick="openWebAuthModal('login')">
                        <i class='bx bx-user' style="font-size:1.15rem;"></i>
                        <span>Ingresar</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Botón independiente de Carrito (siempre visible, con o sin sesión) -->
            <a href="<?php echo $isWebLogged ? '/mi-cuenta?tab=carrito' : '/carrito'; ?>"
            class="lvr-header-cart-btn"
            title="Ver carrito"
            aria-label="Ver carrito">
                <i class='bx bx-cart'></i>
                <span id="header-cart-badge" class="lvr-header-cart-badge js-cart-count" style="<?php echo $webCartCount > 0 ? '' : 'display:none;'; ?>">
                    <?php echo $webCartCount; ?>
                </span>
            </a>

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
                    <li class="nav-item"><a href="/envios" class="nav-link">Envíos</a></li>

                </ul>
            </nav>
        </div>
    </div>
</header>

<main class="main-content">