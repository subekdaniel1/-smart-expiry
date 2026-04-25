<?php
require_once '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Accept both JSON and form-encoded input
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$alertId = null;
$markAll = false;

if (strpos($contentType, 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
    $alertId = $data['alert_id'] ?? null;
    $markAll = !empty($data['mark_all']);
} else {
    $alertId = $_POST['alert_id'] ?? null;
    $markAll = !empty($_POST['mark_all']);
}

$userId = getCurrentUserId();

if ($markAll) {
    $success = markAllAlertsRead($pdo, $userId);
    echo json_encode(['success' => $success, 'marked_all' => true]);
} elseif ($alertId) {
    $success = markAlertRead($pdo, (int) $alertId, $userId);
    echo json_encode(['success' => $success]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid alert ID or missing mark_all flag']);
}

