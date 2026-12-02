<?php
// app/model/WebUser.php

class WebUser
{
    private $db;

    public function __construct($connection)
    {
        $this->db = $connection;
    }

    public function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) return null;
        $clean = preg_replace('/[^0-9+]/', '', trim($phone));
        return $clean !== '' ? $clean : null;
    }

    public function normalizeDni(?string $dni): string
    {
        return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', trim((string)$dni)));
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id_web_user, name, email, phone, avatar, dni, created_at FROM web_users WHERE id_web_user = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function findByIdentifier(string $identifier): ?array
    {
        $identifier = trim($identifier);
        if ($identifier === '') return null;

        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        if ($isEmail) {
            $email = strtolower($identifier);
            $stmt = $this->db->prepare("SELECT * FROM web_users WHERE LOWER(email) = ? LIMIT 1");
            $stmt->bind_param("s", $email);
        } else {
            $phone = $this->normalizePhone($identifier);
            if (!$phone) return null;
            $stmt = $this->db->prepare("SELECT * FROM web_users WHERE phone = ? LIMIT 1");
            $stmt->bind_param("s", $phone);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function register(?string $name, ?string $email, ?string $phone, string $password): array
    {
        $email = ($email !== null && trim($email) !== '') ? strtolower(trim($email)) : null;
        $phone = $this->normalizePhone($phone);
        $name  = ($name !== null && trim($name) !== '') ? trim($name) : null;

        if ($email === null && $phone === null) {
            return ['success' => false, 'message' => 'Debes ingresar un correo electrónico o un número de teléfono.'];
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'El correo electrónico no es válido.'];
        }
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.'];
        }

        // Verificar duplicados
        if ($email !== null) {
            $chk = $this->db->prepare("SELECT id_web_user FROM web_users WHERE LOWER(email) = ? LIMIT 1");
            $chk->bind_param("s", $email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $chk->close();
                return ['success' => false, 'message' => 'Ese correo ya está registrado.'];
            }
            $chk->close();
        }
        if ($phone !== null) {
            $chk = $this->db->prepare("SELECT id_web_user FROM web_users WHERE phone = ? LIMIT 1");
            $chk->bind_param("s", $phone);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $chk->close();
                return ['success' => false, 'message' => 'Ese número de teléfono ya está registrado.'];
            }
            $chk->close();
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("INSERT INTO web_users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $phone, $hash);
        if ($stmt->execute()) {
            $id = (int)$stmt->insert_id;
            $stmt->close();
            return ['success' => true, 'id' => $id];
        }
        $stmt->close();
        return ['success' => false, 'message' => 'No se pudo completar el registro.'];
    }

    public function updateProfile(int $userId, ?string $name, ?string $email, ?string $phone): bool
    {
        $name  = ($name !== null && trim($name) !== '') ? trim($name) : null;
        $email = ($email !== null && trim($email) !== '') ? strtolower(trim($email)) : null;
        $phone = $this->normalizePhone($phone);
        if ($email === null && $phone === null) return false;

        $stmt = $this->db->prepare("UPDATE web_users SET name = ?, email = ?, phone = ? WHERE id_web_user = ?");
        $stmt->bind_param("sssi", $name, $email, $phone, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function updateAvatar(int $userId, string $fileName): bool
    {
        $stmt = $this->db->prepare("UPDATE web_users SET avatar = ? WHERE id_web_user = ?");
        $stmt->bind_param("si", $fileName, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // --- VINCULACIÓN DE CÉDULA CONTRA TABLA INTERNA `clients` ---
    public function linkDniAndFetchReceipts(int $userId, string $rawDni): array
    {
        $normDni = $this->normalizeDni($rawDni);
        if (strlen($normDni) < 5) {
            return ['success' => false, 'message' => 'Ingresa una cédula o documento válido.'];
        }

        // Buscar coincidencia exacta (ignorando guiones y espacios) en tabla interna `clients`
        $stmt = $this->db->prepare("
            SELECT client_id_number, client_name
            FROM clients
            WHERE REPLACE(REPLACE(UPPER(client_id_number), '-', ''), ' ', '') = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $normDni);
        $stmt->execute();
        $clientRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$clientRow) {
            return ['success' => false, 'message' => 'No encontramos ningún registro en taller con esa cédula/DNI.'];
        }

        // Guardar la cédula normalizada en el perfil web_users
        $upd = $this->db->prepare("UPDATE web_users SET dni = ? WHERE id_web_user = ?");
        $upd->bind_param("si", $normDni, $userId);
        $upd->execute();
        $upd->close();

        return [
            'success'  => true,
            'dni'      => $normDni,
            'receipts' => $this->getPublicReceiptsByDni($normDni)
        ];
    }

    public function getPublicReceiptsByDni(?string $dni): array
    {
        $normDni = $this->normalizeDni($dni);
        if ($normDni === '') return [];

        $stmt = $this->db->prepare("
            SELECT id_receipt, receipt_code, access_token, items_json, service_status, payment_status, created_at
            FROM receipts
            WHERE REPLACE(REPLACE(UPPER(client_id_number), '-', ''), ' ', '') = ?
              AND access_token IS NOT NULL AND access_token != ''
            ORDER BY created_at DESC
        ");
        $stmt->bind_param("s", $normDni);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // --- FAVORITOS ---
    public function toggleFavorite(int $userId, int $productId): array
    {
        $chk = $this->db->prepare("SELECT id_favorite FROM web_user_favorites WHERE web_user_id = ? AND product_id = ?");
        $chk->bind_param("ii", $userId, $productId);
        $chk->execute();
        $exists = $chk->get_result()->num_rows > 0;
        $chk->close();

        if ($exists) {
            $del = $this->db->prepare("DELETE FROM web_user_favorites WHERE web_user_id = ? AND product_id = ?");
            $del->bind_param("ii", $userId, $productId);
            $del->execute();
            $del->close();
            return ['favorited' => false];
        } else {
            $ins = $this->db->prepare("INSERT INTO web_user_favorites (web_user_id, product_id) VALUES (?, ?)");
            $ins->bind_param("ii", $userId, $productId);
            $ins->execute();
            $ins->close();
            return ['favorited' => true];
        }
    }

    public function getFavoriteIds(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT product_id FROM web_user_favorites WHERE web_user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return array_map('intval', array_column($rows, 'product_id'));
    }

    public function getFavorites(int $userId): array
    {
        $sql = "
            SELECT p.id_product, p.name, p.sku, p.price AS original_price, p.stock,
                   p.hidden AS product_hidden,
                   COALESCE(cat.hidden, 0) AS category_hidden,
                   COALESCE(br.hidden, 0) AS brand_hidden,
                   o.price AS offer_price,
                   (SELECT pi.file_name FROM product_images pi WHERE pi.product = p.id_product ORDER BY pi.display_order ASC LIMIT 1) AS image
            FROM web_user_favorites f
            INNER JOIN products p ON p.id_product = f.product_id
            LEFT JOIN categories cat ON cat.id_category = p.category
            LEFT JOIN brands br ON br.id_brand = p.brand
            LEFT JOIN offers o ON o.product = p.id_product
            WHERE f.web_user_id = ?
            ORDER BY f.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // --- CARRITO ---
    public function addToCart(int $userId, int $productId, int $qty = 1): bool
    {
        $qty = max(1, $qty);
        $stmt = $this->db->prepare("
            INSERT INTO web_user_cart (web_user_id, product_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
        ");
        $stmt->bind_param("iii", $userId, $productId, $qty);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function updateCartQty(int $userId, int $productId, int $qty): bool
    {
        if ($qty <= 0) {
            $stmt = $this->db->prepare("DELETE FROM web_user_cart WHERE web_user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $userId, $productId);
        } else {
            $stmt = $this->db->prepare("UPDATE web_user_cart SET quantity = ? WHERE web_user_id = ? AND product_id = ?");
            $stmt->bind_param("iii", $qty, $userId, $productId);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getCart(int $userId): array
    {
        $sql = "
            SELECT c.product_id, c.quantity, p.name, p.sku, p.price AS original_price, p.stock,
                   p.hidden AS product_hidden,
                   COALESCE(cat.hidden, 0) AS category_hidden,
                   COALESCE(br.hidden, 0) AS brand_hidden,
                   o.price AS offer_price,
                   (SELECT pi.file_name FROM product_images pi WHERE pi.product = p.id_product ORDER BY pi.display_order ASC LIMIT 1) AS image
            FROM web_user_cart c
            INNER JOIN products p ON p.id_product = c.product_id
            LEFT JOIN categories cat ON cat.id_category = p.category
            LEFT JOIN brands br ON br.id_brand = p.brand
            LEFT JOIN offers o ON o.product = p.id_product
            WHERE c.web_user_id = ?
            ORDER BY c.updated_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getCartCount(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(quantity), 0) AS total FROM web_user_cart WHERE web_user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['total'] ?? 0);
    }

    public function getProductsByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));

        $sql = "
            SELECT p.id_product AS product_id, p.name, p.sku, p.price AS original_price, p.stock,
                   p.hidden AS product_hidden,
                   COALESCE(cat.hidden, 0) AS category_hidden,
                   COALESCE(br.hidden, 0) AS brand_hidden,
                   o.price AS offer_price,
                   (SELECT pi.file_name FROM product_images pi WHERE pi.product = p.id_product ORDER BY pi.display_order ASC LIMIT 1) AS image
            FROM products p
            LEFT JOIN categories cat ON cat.id_category = p.category
            LEFT JOIN brands br ON br.id_brand = p.brand
            LEFT JOIN offers o ON o.product = p.id_product
            WHERE p.id_product IN ($placeholders)
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function mergeGuestCart(int $userId, array $guestCart): void
    {
        foreach ($guestCart as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if ($pid > 0 && $qty > 0) {
                $this->addToCart($userId, $pid, $qty);
            }
        }
    }
}