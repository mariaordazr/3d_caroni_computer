<?php
// app/model/OrderSystem.php

class OrderSystem
{
    private $db;

    public function __construct($connection)
    {
        $this->db = $connection;
    }

    // ==================== TASA BCV ====================
    public function getBcvRate(): float
    {
        // Caché en sesión por 30 minutos para no ralentizar cada carga
        if (!empty($_SESSION['bcv_rate_cache']) && !empty($_SESSION['bcv_rate_time']) && (time() - $_SESSION['bcv_rate_time']) < 1800) {
            return (float)$_SESSION['bcv_rate_cache'];
        }

        $rate = 0.0;
        $ctx = stream_context_create([
            'http' => ['timeout' => 3],
            'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false]
        ]);
        $json = @file_get_contents('https://ve.dolarapi.com/v1/dolares/oficial', false, $ctx);
        if ($json) {
            $data = json_decode($json, true);
            if (!empty($data['promedio'])) {
                $rate = (float)$data['promedio'];
            }
        }

        if ($rate > 0) {
            $_SESSION['bcv_rate_cache'] = $rate;
            $_SESSION['bcv_rate_time']  = time();
            return $rate;
        }

        return (float)($_SESSION['bcv_rate_cache'] ?? 0.0);
    }

    // ==================== MÉTODOS DE PAGO ====================
    public function getPaymentMethods(bool $onlyActive = false): array
    {
        $where = $onlyActive ? "WHERE is_active = 1" : "";
        $res = $this->db->query("SELECT * FROM checkout_payment_methods $where ORDER BY display_order ASC, id_method DESC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getPaymentMethodById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM checkout_payment_methods WHERE id_method = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function savePaymentMethod(?int $id, string $title, string $details, ?string $qrImage, int $isActive = 1): bool
    {
        if ($id && $id > 0) {
            $stmt = $this->db->prepare("UPDATE checkout_payment_methods SET title = ?, details = ?, qr_image = ?, is_active = ? WHERE id_method = ?");
            $stmt->bind_param("sssii", $title, $details, $qrImage, $isActive, $id);
        } else {
            $stmt = $this->db->prepare("INSERT INTO checkout_payment_methods (title, details, qr_image, is_active) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $title, $details, $qrImage, $isActive);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function deletePaymentMethod(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM checkout_payment_methods WHERE id_method = ?");
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // ==================== ÓRDENES ====================
    public function createOrder(array $data): ?array
    {
        $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $stmt = $this->db->prepare("
            INSERT INTO orders (
                order_code, web_user_id, customer_name, customer_contact,
                items_json, total_usd, bcv_rate, total_bs,
                payment_method_id, payment_method_title,
                payer_dni, payer_bank, payer_phone, reference_number
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "sisssdddisssss",
            $orderCode,
            $data['web_user_id'],
            $data['customer_name'],
            $data['customer_contact'],
            $data['items_json'],
            $data['total_usd'],
            $data['bcv_rate'],
            $data['total_bs'],
            $data['payment_method_id'],
            $data['payment_method_title'],
            $data['payer_dni'],
            $data['payer_bank'],
            $data['payer_phone'],
            $data['reference_number']
        );
        if ($stmt->execute()) {
            $id = (int)$stmt->insert_id;
            $stmt->close();
            return ['id_order' => $id, 'order_code' => $orderCode];
        }
        $stmt->close();
        return null;
    }

    public function getAllOrders(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];
        $types = "";

        if (!empty($filters['status'])) {
            $where[] = "o.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        if (!empty($filters['search'])) {
            $q = '%' . trim($filters['search']) . '%';
            $where[] = "(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.payer_dni LIKE ? OR o.reference_number LIKE ? OR o.payer_phone LIKE ?)";
            array_push($params, $q, $q, $q, $q, $q);
            $types .= "sssss";
        }

        $sql = "SELECT o.*, wu.email AS web_user_email, wu.phone AS web_user_phone
                FROM orders o
                LEFT JOIN web_users wu ON wu.id_web_user = o.web_user_id
                WHERE " . implode(" AND ", $where) . "
                ORDER BY o.created_at DESC";

        $stmt = $this->db->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getOrderById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE id_order = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function getOrdersByWebUser(int $webUserId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE web_user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $webUserId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function updateOrderStatus(int $id, string $status, ?string $notes = null): bool
    {
        $allowed = ['pending', 'approved', 'completed', 'rejected'];
        if (!in_array($status, $allowed, true)) return false;

        if ($notes !== null) {
            $stmt = $this->db->prepare("UPDATE orders SET status = ?, admin_notes = ? WHERE id_order = ?");
            $stmt->bind_param("ssi", $status, $notes, $id);
        } else {
            $stmt = $this->db->prepare("UPDATE orders SET status = ? WHERE id_order = ?");
            $stmt->bind_param("si", $status, $id);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function deleteOrder(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM orders WHERE id_order = ?");
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function clearWebUserCart(int $webUserId): void
    {
        $stmt = $this->db->prepare("DELETE FROM web_user_cart WHERE web_user_id = ?");
        $stmt->bind_param("i", $webUserId);
        $stmt->execute();
        $stmt->close();
    }

    // ==================== USUARIOS WEB REGISTRADOS ====================
    public function getAllWebUsers(?string $search = null): array
    {
        $sql = "SELECT wu.id_web_user, wu.name, wu.email, wu.phone, wu.dni, wu.avatar, wu.created_at,
                       (SELECT COUNT(*) FROM orders o WHERE o.web_user_id = wu.id_web_user) AS orders_count,
                       (SELECT COUNT(*) FROM web_user_favorites f WHERE f.web_user_id = wu.id_web_user) AS favs_count
                FROM web_users wu";
        if (!empty($search)) {
            $q = '%' . trim($search) . '%';
            $sql .= " WHERE wu.name LIKE ? OR wu.email LIKE ? OR wu.phone LIKE ? OR wu.dni LIKE ?";
            $sql .= " ORDER BY wu.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ssss", $q, $q, $q, $q);
        } else {
            $sql .= " ORDER BY wu.created_at DESC";
            $stmt = $this->db->prepare($sql);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function deleteWebUser(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM web_users WHERE id_web_user = ?");
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // ==================== NOTIFICACIONES ====================
    public function createNotification(string $recipientType, ?int $recipientId, string $title, string $message, ?string $link = null): bool
    {
        $stmt = $this->db->prepare("INSERT INTO notifications (recipient_type, recipient_id, title, message, link) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sisss", $recipientType, $recipientId, $title, $message, $link);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getNotifications(string $recipientType, ?int $recipientId = null, int $limit = 40): array
    {
        if ($recipientType === 'admin') {
            $stmt = $this->db->prepare("SELECT * FROM notifications WHERE recipient_type = 'admin' ORDER BY created_at DESC LIMIT ?");
            $stmt->bind_param("i", $limit);
        } else {
            $stmt = $this->db->prepare("SELECT * FROM notifications WHERE recipient_type = 'web_user' AND recipient_id = ? ORDER BY created_at DESC LIMIT ?");
            $stmt->bind_param("ii", $recipientId, $limit);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function countUnreadNotifications(string $recipientType, ?int $recipientId = null): int
    {
        if ($recipientType === 'admin') {
            $res = $this->db->query("SELECT COUNT(*) AS total FROM notifications WHERE recipient_type = 'admin' AND is_read = 0");
            return (int)($res->fetch_assoc()['total'] ?? 0);
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM notifications WHERE recipient_type = 'web_user' AND recipient_id = ? AND is_read = 0");
        $stmt->bind_param("i", $recipientId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['total'] ?? 0);
    }

    public function markNotificationsRead(string $recipientType, ?int $recipientId = null, ?int $notificationId = null): bool
    {
        if ($notificationId && $notificationId > 0) {
            if ($recipientType === 'admin') {
                $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id_notification = ? AND recipient_type = 'admin'");
                $stmt->bind_param("i", $notificationId);
            } else {
                $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id_notification = ? AND recipient_type = 'web_user' AND recipient_id = ?");
                $stmt->bind_param("ii", $notificationId, $recipientId);
            }
        } else {
            if ($recipientType === 'admin') {
                $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_type = 'admin' AND is_read = 0");
            } else {
                $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_type = 'web_user' AND recipient_id = ? AND is_read = 0");
                $stmt->bind_param("i", $recipientId);
            }
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}