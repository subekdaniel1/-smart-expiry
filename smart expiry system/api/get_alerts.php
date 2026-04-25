<?php
require_once '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Lightweight count-only mode for badge updates
if (isset($_GET['count']) && $_GET['count'] == '1') {
    $count = getAlertCount($pdo, getCurrentUserId());
    echo json_encode([
        'success' => true,
        'count' => $count
    ]);
    exit;
}

// Generate fresh alerts on API call
generateAlerts($pdo, getCurrentUserId());

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
$alerts = getUnreadAlerts($pdo, getCurrentUserId(), $limit);
$count = getAlertCount($pdo, getCurrentUserId());

echo json_encode([
    'success' => true,
    'count' => $count,
    'alerts' => $alerts
]);

