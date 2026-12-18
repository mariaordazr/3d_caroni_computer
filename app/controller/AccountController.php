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

        $rawBody = file_get_contents('php://input');
        $input   = !empty($_POST) ? $_POST : (json_decode($rawBody, true) ?: []);

        $reportMode = $input['report_mode'] ?? 'data';
        $payerDni   = trim($input['payer_dni'] ?? '');
        $payerBank  = trim($input['payer_bank'] ?? '');
        $payerPhone = trim($input['payer_phone'] ?? '');
        $reference  = trim($input['reference_number'] ?? '');
        $methodId   = (int)($input['payment_method_id'] ?? 0);
        $guestName  = trim($input['customer_name'] ?? '');
        $clientBcv  = (float)($input['bcv_rate'] ?? 0);
        $hasProof   = isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK;

        if ($reportMode === 'photo') {
            if (!$hasProof) {
                echo json_encode(['success' => false, 'message' => 'Por favor adjunta la foto del comprobante de pago.']);
                exit;
            }
        } else {
            if ($payerDni === '' || $payerBank === '' || $payerPhone === '' || $reference === '') {
                echo json_encode(['success' => false, 'message' => 'Por favor completa cédula, banco, teléfono y número de referencia.']);
                exit;
            }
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

        $proofUrl = null;
        if ($hasProof) {
            $dniPrefix    = !empty($webUser['dni']) ? $webUser['dni'] : ($payerDni ?: 'Web');
            $cleanClient  = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $customerName);
            $clientFolder = trim($dniPrefix . ' - ' . $cleanClient);
            $proofUrl     = $this->uploadProductPaymentProofToDrive($clientFolder, $_FILES['payment_proof']);
            if (!$proofUrl) {
                echo json_encode(['success' => false, 'message' => 'No se pudo subir el comprobante a Google Drive. Intenta de nuevo.']);
                exit;
            }
            if ($reference === '') $reference = 'Comprobante adjunto';
        }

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
            'payment_proof_url'    => $proofUrl,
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

    private function uploadProductPaymentProofToDrive(string $clientFolder, array $file): ?string
    {
        $stmt = $this->db->prepare("SELECT value FROM google_drive WHERE name IN ('api_products', 'api_video_products') ORDER BY FIELD(name, 'api_products', 'api_video_products') LIMIT 1");
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $webhookUrl = trim((string)($row['value'] ?? ''));

        if ($webhookUrl === '') {
            error_log('uploadProductPaymentProofToDrive: URL vacía en tabla google_drive (api_products/api_video_products).');
            return null;
        }

        $rawBytes = @file_get_contents($file['tmp_name']);
        if ($rawBytes === false || $rawBytes === '') {
            error_log('uploadProductPaymentProofToDrive: No se pudo leer el archivo temporal.');
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg');
        $payload = [
            'action'       => 'uploadProductPaymentProof',
            'clientFolder' => $clientFolder,
            'file'         => [
                'fileName' => 'pago_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext,
                'mimeType' => $file['type'] ?: 'image/jpeg',
                'base64'   => base64_encode($rawBytes)
            ]
        ];

        $ch = curl_init($webhookUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $res      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = is_string($res) ? json_decode($res, true) : null;
        if (is_array($json) && ($json['status'] ?? '') === 'success') {
            $link = $json['viewLink']
                ?? $json['directUrl']
                ?? $json['fileLink']
                ?? ($json['files'][0]['viewLink'] ?? $json['files'][0]['directUrl'] ?? null);
            if (!empty($link)) {
                return (string)$link;
            }
        }

        error_log("uploadProductPaymentProofToDrive FAIL HTTP {$httpCode} | cURL: {$curlErr} | Body: " . substr((string)$res, 0, 400));
        return null;
    }

    public function getVapidPublicKeyAjax()
    {
        header('Content-Type: application/json');
        $key = trim($_ENV['VAPID_PUBLIC_KEY'] ?? $_SERVER['VAPID_PUBLIC_KEY'] ?? '');
        echo json_encode(['success' => $key !== '', 'publicKey' => $key]);
        exit;
    }

    public function savePushSubscriptionAjax()
    {
        header('Content-Type: application/json');
        $uid = $this->getCurrentUserId();
        if (!$uid) {
            echo json_encode(['success' => false]);
            exit;
        }
        $input    = json_decode(file_get_contents('php://input'), true) ?: [];
        $endpoint = $input['endpoint'] ?? '';
        $p256dh   = $input['keys']['p256dh'] ?? '';
        $auth     = $input['keys']['auth'] ?? '';

        $ok = $this->orderSystem->savePushSubscription('web_user', $uid, $endpoint, $p256dh, $auth);
        echo json_encode(['success' => $ok]);
        exit;
    }

    private function sendVerificationEmail(string $toEmail, string $subject, string $code, string $headline, string $intro): bool
    {
        $siteName = $this->siteContentModel->getValue('page_title') ?: 'Caroní Computer';
        $html = "
            <div style='font-family:Inter,Arial,sans-serif; max-width:520px; margin:0 auto; padding:24px; border:1px solid #e2e8f0; border-radius:12px; color:#0f172a;'>
                <h2 style='margin:0 0 8px 0; color:#1b4779;'>{$headline}</h2>
                <p style='font-size:14px; color:#475569; line-height:1.5;'>{$intro}</p>
                <div style='margin:22px 0; text-align:center;'>
                    <span style='display:inline-block; font-size:28px; font-weight:800; letter-spacing:8px; padding:12px 24px; background:#eff6ff; color:#1d4ed8; border:1px dashed #93c5fd; border-radius:10px;'>
                        {$code}
                    </span>
                </div>
                <p style='font-size:12px; color:#64748b;'>Este código vence en 15 minutos. Si no solicitaste esta acción, puedes ignorar este correo.</p>
                <hr style='border:none; border-top:1px solid #e2e8f0; margin:18px 0;'>
                <small style='color:#94a3b8;'>{$siteName}</small>
            </div>
        ";

        // Intentar primero con PHPMailer si está instalado y configurado en .env
        if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            $host = $_ENV['SMTP_HOST'] ?? $_ENV['MAIL_HOST'] ?? '';
            $user = $_ENV['SMTP_USER'] ?? $_ENV['SMTP_USERNAME'] ?? $_ENV['MAIL_USERNAME'] ?? '';
            $pass = $_ENV['SMTP_PASS'] ?? $_ENV['SMTP_PASSWORD'] ?? $_ENV['MAIL_PASSWORD'] ?? '';
            $port = (int)($_ENV['SMTP_PORT'] ?? $_ENV['MAIL_PORT'] ?? 465);
            $from = $_ENV['SMTP_FROM'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? $user;

            if ($host && $user && $pass) {
                try {
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = $host;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $user;
                    $mail->Password   = $pass;
                    $mail->SMTPSecure = ($port === 465)
                        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = $port;
                    $mail->CharSet    = 'UTF-8';

                    $mail->setFrom($from, $siteName);
                    $mail->addAddress($toEmail);
                    $mail->isHTML(true);
                    $mail->Subject = $subject;
                    $mail->Body    = $html;
                    $mail->AltBody = "{$headline}\n\n{$intro}\n\nTu código es: {$code} (válido por 15 minutos).";
                    return $mail->send();
                } catch (\Throwable $e) {
                    error_log('Error PHPMailer verificación: ' . $e->getMessage());
                }
            }
        }

        // Respaldo con mail() nativo del hosting
        $fromHost = preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'caronicomputer.com');
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $headers .= "From: {$siteName} <no-reply@{$fromHost}>\r\n";
        return @mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers);
    }

    // --- REGISTRO EN 2 PASOS (CONFIRMAR CORREO ANTES DE CREAR CUENTA) ---
    public function sendRegisterCodeAjax()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $name     = trim($_POST['name'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Ingresa un correo electrónico válido.']);
            exit;
        }
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
            exit;
        }

        $dupError = $this->webUserModel->checkDuplicateForRegister($email, $phone !== '' ? $phone : null);
        if ($dupError) {
            echo json_encode(['success' => false, 'message' => $dupError]);
            exit;
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $payload = [
            'name'          => $name,
            'email'         => $email,
            'phone'         => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT)
        ];

        $this->webUserModel->saveVerificationCode($email, 'register', $code, $payload, 15);

        $sent = $this->sendVerificationEmail(
            $email,
            'Código de verificación para tu cuenta',
            $code,
            'Confirma tu correo electrónico',
            'Usa el siguiente código para completar el registro de tu cuenta:'
        );

        if (!$sent) {
            echo json_encode(['success' => false, 'message' => 'No pudimos enviar el correo en este momento. Intenta nuevamente.']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Te enviamos un código de 6 dígitos a tu correo.']);
        exit;
    }

    public function verifyRegisterCodeAjax()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $code  = preg_replace('/\D+/', '', $_POST['code'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($code) !== 6) {
            echo json_encode(['success' => false, 'message' => 'Ingresa el código de 6 dígitos enviado a tu correo.']);
            exit;
        }

        $check = $this->webUserModel->verifyCode($email, 'register', $code);
        if (!$check['success'] || empty($check['payload'])) {
            echo json_encode(['success' => false, 'message' => $check['message'] ?? 'Código inválido.']);
            exit;
        }

        $p = $check['payload'];
        $dupError = $this->webUserModel->checkDuplicateForRegister($p['email'], $p['phone'] !== '' ? $p['phone'] : null);
        if ($dupError) {
            $this->webUserModel->deleteVerificationCode($email, 'register');
            echo json_encode(['success' => false, 'message' => $dupError]);
            exit;
        }

        $newId = $this->webUserModel->createVerifiedUser(
            $p['name'] ?? null,
            $p['email'],
            ($p['phone'] ?? '') !== '' ? $p['phone'] : null,
            $p['password_hash']
        );

        if (!$newId) {
            echo json_encode(['success' => false, 'message' => 'No se pudo crear el usuario. Intenta de nuevo.']);
            exit;
        }

        $this->webUserModel->deleteVerificationCode($email, 'register');

        $_SESSION['web_user_id']     = $newId;
        $_SESSION['web_user_name']   = trim((string)($p['name'] ?? '')) ?: $p['email'];
        $_SESSION['web_user_avatar'] = '';

        $this->orderSystem->createNotification(
            'admin',
            null,
            'Nuevo usuario web registrado',
            $_SESSION['web_user_name'] . ' verificó su correo y creó una cuenta en la tienda.',
            '/admin/web-users'
        );

        if (!empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
            $this->webUserModel->mergeGuestCart($newId, $_SESSION['guest_cart']);
            unset($_SESSION['guest_cart']);
        }

        echo json_encode(['success' => true, 'redirect_url' => '/mi-cuenta']);
        exit;
    }

    // --- RECUPERACIÓN DE CONTRASEÑA ---
    public function forgotPassword()
    {
        if ($this->getCurrentUserId()) {
            header('Location: /mi-cuenta');
            exit;
        }
        extract($this->getHeaderData());
        $pageTitle = 'Recuperar contraseña';
        include ROOT_PATH . 'app/views/public/account/forgot-password.php';
    }

    public function sendResetCodeAjax()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Ingresa un correo electrónico válido.']);
            exit;
        }

        $user = $this->webUserModel->findByEmail($email);
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'No encontramos ninguna cuenta asociada a ese correo.']);
            exit;
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->webUserModel->saveVerificationCode($email, 'reset_password', $code, null, 15);

        $sent = $this->sendVerificationEmail(
            $email,
            'Código para restablecer tu contraseña',
            $code,
            'Restablecer contraseña',
            'Recibimos una solicitud para cambiar tu contraseña. Ingresa este código en la página:'
        );

        if (!$sent) {
            echo json_encode(['success' => false, 'message' => 'No se pudo enviar el correo. Intenta más tarde.']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Código enviado. Revisa tu bandeja de entrada o spam.']);
        exit;
    }

    public function resetPasswordAjax()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $email       = strtolower(trim($_POST['email'] ?? ''));
        $code        = preg_replace('/\D+/', '', $_POST['code'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($code) !== 6) {
            echo json_encode(['success' => false, 'message' => 'Ingresa un correo y código de 6 dígitos válidos.']);
            exit;
        }
        if (strlen($newPassword) < 6) {
            echo json_encode(['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.']);
            exit;
        }
        if ($newPassword !== $confirmPass) {
            echo json_encode(['success' => false, 'message' => 'Las contraseñas no coinciden.']);
            exit;
        }

        $check = $this->webUserModel->verifyCode($email, 'reset_password', $code);
        if (!$check['success']) {
            echo json_encode(['success' => false, 'message' => $check['message']]);
            exit;
        }

        if (!$this->webUserModel->updatePasswordByEmail($email, $newPassword)) {
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar la contraseña.']);
            exit;
        }

        $this->webUserModel->deleteVerificationCode($email, 'reset_password');
        echo json_encode(['success' => true, 'redirect_url' => '/ingresar?reset=1']);
        exit;
    }
}