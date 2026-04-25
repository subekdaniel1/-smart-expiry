<?php
/**
 * Smart Inventory and Expiry Tracker - Helper Functions
 */
require_once 'config.php';

// Authentication Functions
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireAuth();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function getCurrentUserId(): int {
    return $_SESSION['user_id'] ?? 0;
}

// Security Functions
function sanitize(string $data): string {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Flash Messages
function setFlash(string $type, string $message): void {
    $_SESSION['flash'][$type] = $message;
}

function getFlash(): array {
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

// Date & Time Helpers
function daysUntilExpiry(string $expiryDate): int {
    $expiry = new DateTime($expiryDate);
    $today = new DateTime();
    $interval = $today->diff($expiry);
    return (int) $interval->format('%r%a');
}

function formatDate(string $date, string $format = 'M d, Y'): string {
    return date($format, strtotime($date));
}

// Product Status Logic
function getProductStatus(string $expiryDate, int $threshold = DEFAULT_EXPIRY_THRESHOLD): string {
    $days = daysUntilExpiry($expiryDate);
    if ($days < 0) return 'expired';
    if ($days <= $threshold) return 'expiring';
    return 'active';
}

function getStatusBadge(string $status): string {
    $badges = [
        'active'   => '<span class="badge badge-success">Active</span>',
        'expiring' => '<span class="badge badge-warning">Expiring Soon</span>',
        'expired'  => '<span class="badge badge-danger">Expired</span>',
        'depleted' => '<span class="badge badge-secondary">Depleted</span>'
    ];
    return $badges[$status] ?? '<span class="badge">Unknown</span>';
}

// Alert System (Dashboard-based, fast)
function generateAlerts(PDO $pdo, int $userId): int {
    $count = 0;
    $today = date('Y-m-d');
    $thresholdDate = date('Y-m-d', strtotime("+" . DEFAULT_EXPIRY_THRESHOLD . " days"));

    // Find products expiring soon or expired that don't have recent alerts
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = ?
        AND p.status IN ('active', 'expiring', 'expired')
        AND p.quantity > 0
        AND NOT EXISTS (
            SELECT 1 FROM alerts a 
            WHERE a.product_id = p.id 
            AND a.user_id = p.user_id
            AND a.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        )
    ");
    $stmt->execute([$userId]);
    $products = $stmt->fetchAll();

    foreach ($products as $product) {
        $daysLeft = daysUntilExpiry($product['expiry_date']);
        $alertType = null;
        $message = '';

        if ($daysLeft < 0) {
            $alertType = 'expired';
            $message = "'{$product['name']}' (Batch: {$product['batch_number']}) has EXPIRED since " . formatDate($product['expiry_date']) . ". Please remove from inventory.";
        } elseif ($daysLeft <= $product['threshold_days']) {
            $alertType = 'expiring';
            $message = "'{$product['name']}' (Batch: {$product['batch_number']}) expires in {$daysLeft} day(s) on " . formatDate($product['expiry_date']) . ".";
        }

        if ($alertType && $message) {
            $ins = $pdo->prepare("
                INSERT INTO alerts (user_id, product_id, alert_type, message) 
                VALUES (?, ?, ?, ?)
            ");
            $ins->execute([$userId, $product['id'], $alertType, $message]);
            $count++;
        }
    }

    return $count;
}

function getUnreadAlerts(PDO $pdo, int $userId, int $limit = 50): array {
    $stmt = $pdo->prepare("
        SELECT a.*, p.name as product_name, p.batch_number
        FROM alerts a
        JOIN products p ON a.product_id = p.id
        WHERE a.user_id = ?
        ORDER BY a.is_read ASC, a.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

function getAlertCount(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM alerts 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function markAlertRead(PDO $pdo, int $alertId, int $userId): bool {
    $stmt = $pdo->prepare("
        UPDATE alerts SET is_read = 1 
        WHERE id = ? AND user_id = ?
    ");
    return $stmt->execute([$alertId, $userId]);
}

function markAllAlertsRead(PDO $pdo, int $userId): bool {
    $stmt = $pdo->prepare("
        UPDATE alerts SET is_read = 1 
        WHERE user_id = ? AND is_read = 0
    ");
    return $stmt->execute([$userId]);
}

// Product Operations
function getProducts(PDO $pdo, int $userId, string $status = '', string $search = ''): array {
    $sql = "
        SELECT p.*, c.name as category_name,
            DATEDIFF(p.expiry_date, CURDATE()) as days_remaining
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = ?
    ";
    $params = [$userId];

    if ($status) {
        $sql .= " AND p.status = ?";
        $params[] = $status;
    }
    if ($search) {
        $sql .= " AND (p.name LIKE ? OR p.batch_number LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY p.expiry_date ASC, p.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProductById(PDO $pdo, int $id, int $userId): ?array {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$id, $userId]);
    $result = $stmt->fetch();
    return $result ?: null;
}

function updateProductStatus(PDO $pdo, int $productId): void {
    $product = getProductById($pdo, $productId, getCurrentUserId());
    if ($product) {
        $status = getProductStatus($product['expiry_date'], $product['threshold_days']);
        $stmt = $pdo->prepare("UPDATE products SET status = ? WHERE id = ?");
        $stmt->execute([$status, $productId]);
    }
}

// Dashboard Statistics
function getDashboardStats(PDO $pdo, int $userId): array {
    $stats = [
        'total_products' => 0,
        'active_products' => 0,
        'expiring_soon' => 0,
        'expired' => 0,
        'total_value' => 0.00,
        'total_waste' => 0.00
    ];

    // Product counts
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'expiring' THEN 1 ELSE 0 END) as expiring,
            SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired,
            SUM(quantity * purchase_price) as inventory_value
        FROM products 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    $stats['total_products'] = (int) $row['total'];
    $stats['active_products'] = (int) $row['active'];
    $stats['expiring_soon'] = (int) $row['expiring'];
    $stats['expired'] = (int) $row['expired'];
    $stats['total_value'] = (float) ($row['inventory_value'] ?? 0);

    // Total waste
    $stmt = $pdo->prepare("
        SELECT SUM(potential_loss) as total_waste 
        FROM waste_logs 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $stats['total_waste'] = (float) ($stmt->fetchColumn() ?? 0);

    return $stats;
}

// Reporting Functions
function getWasteReport(PDO $pdo, int $userId, string $startDate = '', string $endDate = ''): array {
    $sql = "
        SELECT 
            DATE_FORMAT(waste_date, '%Y-%m') as month,
            SUM(quantity_wasted) as total_wasted,
            SUM(potential_loss) as total_loss,
            COUNT(*) as incidents
        FROM waste_logs
        WHERE user_id = ?
    ";
    $params = [$userId];

    if ($startDate && $endDate) {
        $sql .= " AND waste_date BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
    }

    $sql .= " GROUP BY month ORDER BY month DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getCategoryBreakdown(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(c.name, 'Uncategorized') as category,
            COUNT(*) as product_count,
            SUM(p.quantity) as total_quantity,
            SUM(CASE WHEN p.status = 'expired' THEN 1 ELSE 0 END) as expired_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = ?
        GROUP BY c.name
        ORDER BY product_count DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getRestockingSuggestions(PDO $pdo, int $userId): array {
    // Suggest restocking for categories with high expiry rates
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(c.name, 'Uncategorized') as category,
            COUNT(*) as products_count,
            AVG(DATEDIFF(expiry_date, CURDATE())) as avg_days_remaining,
            SUM(quantity) as total_stock
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = ? AND p.status IN ('active', 'expiring')
        GROUP BY c.id
        HAVING avg_days_remaining < 30 OR total_stock < 10
        ORDER BY avg_days_remaining ASC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Activity Logging
function logActivity(PDO $pdo, int $userId, string $action, string $entityType, ?int $entityId = null, string $details = ''): void {
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId, $action, $entityType, $entityId, $details, $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}

// Pagination Helper
function paginate(int $total, int $page, int $perPage = 20): array {
    $totalPages = max(1, ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return [
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages,
        'offset' => $offset,
        'hasNext' => $page < $totalPages,
        'hasPrev' => $page > 1
    ];
}

