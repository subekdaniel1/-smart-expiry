<?php
require_once '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$stats = getDashboardStats($pdo, getCurrentUserId());
$unreadAlerts = getAlertCount($pdo, getCurrentUserId());

// Get quick counts for header
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'expiring' THEN 1 ELSE 0 END) as expiring,
        SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired
    FROM products 
    WHERE user_id = ? AND quantity > 0
");
$stmt->execute([getCurrentUserId()]);
$counts = $stmt->fetch();

echo json_encode([
    'success' => true,
    'stats' => $stats,
    'unread_alerts' => $unreadAlerts,
    'counts' => $counts
]);

