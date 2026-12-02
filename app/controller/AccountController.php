<?php
// app/controller/AccountController.php
require_once ROOT_PATH . 'app/model/WebUser.php';
require_once ROOT_PATH . 'app/model/SiteContent.php';
require_once ROOT_PATH . 'app/model/Category.php';
require_once ROOT_PATH . 'app/model/Brand.php';
require_once ROOT_PATH . 'app/model/OrderSystem.php';

class AccountController
{
    private $db;
    private $webUserModel;
    private $siteContentModel;
    private $orderSystem;

    public function __construct($connection)
    {
        $this->db = $connection;
        $this->webUserModel = new WebUser($connection);
        $this->siteContentModel = new SiteContent($connection);
        $this->orderSystem = new OrderSystem($connection);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function getCurrentUserId(): ?int
    {
        return !empty($_SESSION['web_user_id']) ? (int)$_SESSION['web_user_id'] : null;
    }

    private function requireLogin(bool $isJson = false): int
    {
        $uid = $this->getCurrentUserId();
        if (!$uid) {
            if ($isJson) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Inicia sesión para continuar.']);
                exit;
            }
            header('Location: /ingresar');
            exit;
        }
        return $uid;
    }

    private function getHeaderData(): array
    {
        $categoryModel = new Category($this->db);
        $brandModel    = new Brand($this->db);

        $paymentRows    = $this->siteContentModel->getOrderedContentByPrefix('payment_logo');
        $paymentMethods = array_column($paymentRows, 'content_value');

        return [
            'pageName'         => $this->siteContentModel->getValue('page_title') ?? '',
            'logoImage'        => $this->siteContentModel->getValue('logo_header') ?? 'gruponet.webp',
            'copyrightText'    => $this->siteContentModel->getValue('copyright') ?? '',
            'contactPhone'     => $this->siteContentModel->getValue('contact_number') ?? '',
            'locationHeader'   => $this->siteContentModel->getValue('location_header') ?? '',
            'locationLink'     => $this->siteContentModel->getValue('location_link') ?? '#',
            'locationAddress'  => $this->siteContentModel->getValue('location_address') ?? '',
            'paymentMethods'   => $paymentMethods,
            'facebookLink'     => $this->siteContentModel->getValue('facebook_link') ?? '',
            'instagramLink'    => $this->siteContentModel->getValue('instagram_link') ?? '',
            'youtubeLink'      => $this->siteContentModel->getValue('youtube_link') ?? '',
            'tiktokLink'       => $this->siteContentModel->getValue('tiktok_link') ?? '',
            'moneySymbol'      => $this->siteContentModel->getValue('money_symbol') ?? '$',
            'headerCategories' => $categoryModel->getAllSimple(),
            'headerBrands'     => $brandModel->getAllSimple(),
        ];
    }

    public function login()
    {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

        if ($this->getCurrentUserId()) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
                exit;
            }
            header('Location: /mi-cuenta');
            exit;
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $identifier = trim($_POST['identifier'] ?? '');
            $password   = $_POST['password'] ?? '';

            $user = $this->webUserModel->findByIdentifier($identifier);
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['web_user_id']     = (int)$user['id_web_user'];
                $_SESSION['web_user_name']   = $user['name'] ?: ($user['email'] ?: $user['phone']);
                $_SESSION['web_user_avatar'] = $user['avatar'] ?? '';

                // MOVIDO AQUÍ: Solo se ejecuta si el login fue exitoso
                if (!empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
                    $this->webUserModel->mergeGuestCart((int)$_SESSION['web_user_id'], $_SESSION['guest_cart']);
                    unset($_SESSION['guest_cart']);
                }

                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                }
                header('Location: /mi-cuenta');
                exit;
            } else {
                $error = 'Correo/teléfono o contraseña incorrectos.';
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
        }

        extract($this->getHeaderData());
        $pageTitle = 'Iniciar sesión';
        include ROOT_PATH . 'app/views/public/account/login.php';
    }

    public function register()
    {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

        if ($this->getCurrentUserId()) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
                exit;
            }
            header('Location: /mi-cuenta');
            exit;
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name     = $_POST['name'] ?? null;
            $email    = $_POST['email'] ?? null;
            $phone    = $_POST['phone'] ?? null;
            $password = $_POST['password'] ?? '';

            $res = $this->webUserModel->register($name, $email, $phone, $password);
            if ($res['success']) {
                $_SESSION['web_user_id']     = $res['id'];
                $_SESSION['web_user_name']   = trim((string)$name) ?: (trim((string)$email) ?: trim((string)$phone));
                $_SESSION['web_user_avatar'] = '';
                $this->orderSystem->createNotification(
                    'admin',
                    null,
                    'Nuevo usuario web registrado',
                    ($_SESSION['web_user_name'] ?? 'Un cliente') . ' acaba de crear una cuenta en la tienda.',
                    '/admin/web-users'
                );

                // MOVIDO AQUÍ: Solo se ejecuta si el registro fue exitoso
                if (!empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
                    $this->webUserModel->mergeGuestCart((int)$_SESSION['web_user_id'], $_SESSION['guest_cart']);
                    unset($_SESSION['guest_cart']);
                }

                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                }
                header('Location: /mi-cuenta');
                exit;
            } else {
                $error = $res['message'];
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
        }

        extract($this->getHeaderData());
        $pageTitle = 'Crear cuenta';
        include ROOT_PATH . 'app/views/public/account/register.php';
    }

    public function logout()
    {
        unset($_SESSION['web_user_id'], $_SESSION['web_user_name'], $_SESSION['web_user_avatar']);
        header('Location: /');
        exit;
    }

    public function dashboard()
    {
        $uid       = $this->requireLogin();
        $webUser   = $this->webUserModel->findById($uid);
        $favorites = $this->webUserModel->getFavorites($uid);
        $cartItems = $this->webUserModel->getCart($uid);
        $activeTab = $_GET['tab'] ?? 'perfil';
        $flashMsg  = $_SESSION['web_flash'] ?? '';
        $flashErr  = $_SESSION['web_error'] ?? '';

        $paymentMethodsList = $this->orderSystem->getPaymentMethods(true);
        $bcvRate            = $this->orderSystem->getBcvRate();
        $orders             = $this->orderSystem->getOrdersByWebUser($uid);
        $notifications      = $this->orderSystem->getNotifications('web_user', $uid);
        $unreadNotifCount   = $this->orderSystem->countUnreadNotifications('web_user', $uid);
        unset($_SESSION['web_flash'], $_SESSION['web_error']);

        extract($this->getHeaderData());
        $pageTitle = 'Mi Cuenta';
        include ROOT_PATH . 'app/views/public/account/dashboard.php';
    }

    public function updateProfile()
    {
        $uid = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name  = $_POST['name'] ?? null;
            $email = $_POST['email'] ?? null;
            $phone = $_POST['phone'] ?? null;

            $this->webUserModel->updateProfile($uid, $name, $email, $phone);
            $_SESSION['web_user_name'] = trim((string)$name) ?: (trim((string)$email) ?: trim((string)$phone));

            // Subida de avatar opcional
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $dir = ROOT_PATH . 'public/assets/uploads/web_users/';
                    if (!is_dir($dir)) mkdir($dir, 0777, true);

                    $current = $this->webUserModel->findById($uid);
                    $newFile = 'webuser_' . $uid . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dir . $newFile)) {
                        if (!empty($current['avatar']) && file_exists($dir . $current['avatar'])) {
                            @unlink($dir . $current['avatar']);
                        }
                        $this->webUserModel->updateAvatar($uid, $newFile);
                        $_SESSION['web_user_avatar'] = $newFile;
                    }
                }
            }

            $_SESSION['web_flash'] = 'Perfil actualizado correctamente.';
        }
        header('Location: /mi-cuenta?tab=perfil');
        exit;
    }

    // --- ENDPOINTS AJAX PARA FAVORITOS Y CARRITO ---
    public function toggleFavoriteAjax()
    {
        $uid = $this->requireLogin(true);
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $productId = (int)($input['product_id'] ?? 0);
        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Producto inválido.']);
            exit;
        }
        $res = $this->webUserModel->toggleFavorite($uid, $productId);
        echo json_encode(['success' => true, 'favorited' => $res['favorited']]);
        exit;
    }

    public function cartActionAjax()
    {
        header('Content-Type: application/json');
        $input     = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $action    = $input['action'] ?? 'add';
        $productId = (int)($input['product_id'] ?? 0);
        $qty       = (int)($input['quantity'] ?? 1);

        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Producto inválido.']);
            exit;
        }

        $uid = $this->getCurrentUserId();

        if ($uid) {
            if ($action === 'add') {
                $this->webUserModel->addToCart($uid, $productId, $qty);
            } elseif ($action === 'update') {
                $this->webUserModel->updateCartQty($uid, $productId, $qty);
            } elseif ($action === 'remove') {
                $this->webUserModel->updateCartQty($uid, $productId, 0);
            }
            $count = $this->webUserModel->getCartCount($uid);
        } else {
            if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
                $_SESSION['guest_cart'] = [];
            }
            if ($action === 'add') {
                $_SESSION['guest_cart'][$productId] = ($_SESSION['guest_cart'][$productId] ?? 0) + max(1, $qty);
            } elseif ($action === 'update') {
                if ($qty <= 0) unset($_SESSION['guest_cart'][$productId]);
                else $_SESSION['guest_cart'][$productId] = $qty;
            } elseif ($action === 'remove') {
                unset($_SESSION['guest_cart'][$productId]);
            }
            $count = array_sum($_SESSION['guest_cart']);
        }

        echo json_encode(['success' => true, 'cart_count' => (int)$count]);
        exit;
    }

    public function cart()
    {
        if ($this->getCurrentUserId()) {
            header('Location: /mi-cuenta?tab=carrito');
            exit;
        }

        $guestCart = $_SESSION['guest_cart'] ?? [];
        $products  = $this->webUserModel->getProductsByIds(array_keys($guestCart));
        $cartItems = [];
        $paymentMethodsList = $this->orderSystem->getPaymentMethods(true);
        $bcvRate            = $this->orderSystem->getBcvRate();

        foreach ($products as $p) {
            $pid = (int)$p['product_id'];
            $p['quantity'] = (int)($guestCart[$pid] ?? 1);
            $cartItems[] = $p;
        }

        extract($this->getHeaderData());
        $pageTitle = 'Mi Carrito';
        include ROOT_PATH . 'app/views/public/account/cart-guest.php';
    }

    public function createOrderAjax()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $payerDni   = trim($input['payer_dni'] ?? '');
        $payerBank  = trim($input['payer_bank'] ?? '');
        $payerPhone = trim($input['payer_phone'] ?? '');
        $reference  = trim($input['reference_number'] ?? '');
        $methodId   = (int)($input['payment_method_id'] ?? 0);
        $guestName  = trim($input['customer_name'] ?? '');
        $clientBcv  = (float)($input['bcv_rate'] ?? 0);

        if ($payerDni === '' || $payerBank === '' || $payerPhone === '' || $reference === '') {
            echo json_encode(['success' => false, 'message' => 'Por favor completa cédula, banco, teléfono y número de referencia.']);
            exit;
        }

        $uid = $this->getCurrentUserId();
        $webUser = $uid ? $this->webUserModel->findById($uid) : null;

        // Cargar carrito real desde BD o sesión
        if ($uid) {
            $rawItems = $this->webUserModel->getCart($uid);
        } else {
            $guestCart = $_SESSION['guest_cart'] ?? [];
            $products  = $this->webUserModel->getProductsByIds(array_keys($guestCart));
            $rawItems  = [];
            foreach ($products as $p) {
                $pid = (int)$p['product_id'];
                $p['quantity'] = (int)($guestCart[$pid] ?? 1);
                $rawItems[] = $p;
            }
        }

        // Filtrar solo productos disponibles y recalcular total real en servidor
        $orderItems = [];
        $totalUsd = 0.0;
        foreach ($rawItems as $it) {
            $isPrivate = (!empty($it['product_hidden']) || !empty($it['category_hidden']) || !empty($it['brand_hidden']));
            if ($isPrivate) continue;

            $unit = ($it['offer_price'] !== null && $it['offer_price'] < $it['original_price'])
                ? (float)$it['offer_price'] : (float)$it['original_price'];
            $qty = max(1, (int)$it['quantity']);
            $sub = $unit * $qty;
            $totalUsd += $sub;

            $orderItems[] = [
                'product_id' => (int)$it['product_id'],
                'sku'        => $it['sku'] ?? '',
                'name'       => $it['name'] ?? '',
                'quantity'   => $qty,
                'unit_price' => $unit,
                'subtotal'   => $sub
            ];
        }

        if (empty($orderItems)) {
            echo json_encode(['success' => false, 'message' => 'No hay productos disponibles en tu carrito.']);
            exit;
        }

        $bcvRate = $this->orderSystem->getBcvRate();
        if ($bcvRate <= 0 && $clientBcv > 0) {
            $bcvRate = $clientBcv;
        }
        $totalBs = round($totalUsd * $bcvRate, 2);

        $methodRow   = $methodId > 0 ? $this->orderSystem->getPaymentMethodById($methodId) : null;
        $methodTitle = $methodRow['title'] ?? 'No especificado';

        $customerName    = $webUser ? ($webUser['name'] ?: $guestName ?: 'Cliente Web') : ($guestName ?: 'Cliente Invitado');
        $customerContact = $webUser ? ($webUser['phone'] ?: $webUser['email'] ?: $payerPhone) : $payerPhone;

        $created = $this->orderSystem->createOrder([
            'web_user_id'          => $uid,
            'customer_name'        => $customerName,
            'customer_contact'     => $customerContact,
            'items_json'           => json_encode($orderItems, JSON_UNESCAPED_UNICODE),
            'total_usd'            => $totalUsd,
            'bcv_rate'             => $bcvRate,
            'total_bs'             => $totalBs,
            'payment_method_id'    => $methodRow ? (int)$methodRow['id_method'] : null,
            'payment_method_title' => $methodTitle,
            'payer_dni'            => $payerDni,
            'payer_bank'           => $payerBank,
            'payer_phone'          => $payerPhone,
            'reference_number'     => $reference
        ]);

        if (!$created) {
            echo json_encode(['success' => false, 'message' => 'No se pudo registrar la orden. Intenta nuevamente.']);
            exit;
        }

        // Vaciar carrito
        if ($uid) {
            $this->orderSystem->clearWebUserCart($uid);
        } else {
            unset($_SESSION['guest_cart']);
        }

        $moneySymbol = $this->siteContentModel->getValue('money_symbol') ?? '$';
        $msgAdmin = "{$customerName} reportó un pago ({$methodTitle}) por {$moneySymbol}" . number_format($totalUsd, 2)
                  . ($totalBs > 0 ? " / Bs. " . number_format($totalBs, 2, ',', '.') : "")
                  . " · Ref: {$reference}.";

        // Notificar a Administradores
        $this->orderSystem->createNotification(
            'admin',
            null,
            "Nueva Orden #{$created['order_code']}",
            $msgAdmin,
            '/admin/orders'
        );

        // Notificar al Cliente Web si inició sesión
        if ($uid) {
            $this->orderSystem->createNotification(
                'web_user',
                $uid,
                "Orden #{$created['order_code']} recibida",
                "Hemos recibido tu reporte de pago (Ref: {$reference}). Te avisaremos cuando sea verificado.",
                '/mi-cuenta?tab=pedidos'
            );
        }

        echo json_encode([
            'success'      => true,
            'order_code'   => $created['order_code'],
            'redirect_url' => $uid ? '/mi-cuenta?tab=pedidos' : '/carrito'
        ]);
        exit;
    }

    public function notificationsPollAjax()
    {
        header('Content-Type: application/json');
        $uid = $this->getCurrentUserId();
        if (!$uid) {
            echo json_encode(['success' => true, 'unread' => 0, 'items' => []]);
            exit;
        }
        $items  = $this->orderSystem->getNotifications('web_user', $uid, 15);
        $unread = $this->orderSystem->countUnreadNotifications('web_user', $uid);
        echo json_encode(['success' => true, 'unread' => $unread, 'items' => $items]);
        exit;
    }

    public function markNotificationsReadAjax()
    {
        header('Content-Type: application/json');
        $uid = $this->getCurrentUserId();
        if (!$uid) {
            echo json_encode(['success' => false]);
            exit;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $notifId = !empty($input['id']) ? (int)$input['id'] : null;
        $this->orderSystem->markNotificationsRead('web_user', $uid, $notifId);
        echo json_encode(['success' => true]);
        exit;
    }
}