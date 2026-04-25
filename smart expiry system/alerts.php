<?php
$pageTitle = 'Alerts';
require_once 'includes/header.php';

// Mark single alert as read
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    markAlertRead($pdo, (int) $_GET['read'], getCurrentUserId());
    header('Location: alerts.php');
    exit;
}

// Mark all as read
if (isset($_GET['read_all'])) {
    markAllAlertsRead($pdo, getCurrentUserId());
    header('Location: alerts.php');
    exit;
}

// Get alerts
$filter = $_GET['filter'] ?? 'all';
$limit = 50;

$sql = "
    SELECT a.*, p.name as product_name, p.batch_number
    FROM alerts a
    JOIN products p ON a.product_id = p.id
    WHERE a.user_id = ?
";
$params = [getCurrentUserId()];

if ($filter === 'unread') {
    $sql .= " AND a.is_read = 0";
} elseif ($filter === 'expired') {
    $sql .= " AND a.alert_type = 'expired'";
} elseif ($filter === 'expiring') {
    $sql .= " AND a.alert_type = 'expiring'";
}

$sql .= " ORDER BY a.is_read ASC, a.created_at DESC LIMIT ?";
$params[] = $limit;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alerts = $stmt->fetchAll();

$unreadCount = getAlertCount($pdo, getCurrentUserId());
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-bell"></i> Alerts & Notifications</h2>
        <div class="header-actions">
            <?php if ($unreadCount > 0): ?>
                <a href="alerts.php?read_all=1" class="btn btn-secondary">Mark All Read</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div class="alert-filters">
            <a href="alerts.php" class="btn btn-sm <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline'; ?>">All</a>
            <a href="alerts.php?filter=unread" class="btn btn-sm <?php echo $filter === 'unread' ? 'btn-primary' : 'btn-outline'; ?>">
                Unread <?php if ($unreadCount > 0): ?><span class="badge-count"><?php echo $unreadCount; ?></span><?php endif; ?>
            </a>
            <a href="alerts.php?filter=expiring" class="btn btn-sm <?php echo $filter === 'expiring' ? 'btn-primary' : 'btn-outline'; ?>">Expiring Soon</a>
            <a href="alerts.php?filter=expired" class="btn btn-sm <?php echo $filter === 'expired' ? 'btn-primary' : 'btn-outline'; ?>">Expired</a>
        </div>

        <div class="alerts-list">
            <?php if (empty($alerts)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No alerts at this time. You're all caught up!</p>
                </div>
            <?php else: ?>
                <?php foreach ($alerts as $alert): 
                    $alertClass = $alert['is_read'] ? 'alert-read' : 'alert-unread';
                    $typeClass = 'alert-' . $alert['alert_type'];
                ?>
                    <div class="alert-item <?php echo $alertClass . ' ' . $typeClass; ?>">
                        <div class="alert-icon">
                            <?php if ($alert['alert_type'] === 'expired'): ?>
                                <i class="fas fa-exclamation-circle text-danger"></i>
                            <?php else: ?>
                                <i class="fas fa-clock text-warning"></i>
                            <?php endif; ?>
                        </div>
                        <div class="alert-content">
                            <p><?php echo htmlspecialchars($alert['message']); ?></p>
                            <small><?php echo date('M d, Y H:i', strtotime($alert['created_at'])); ?></small>
                        </div>
                        <div class="alert-actions">
                            <?php if (!$alert['is_read']): ?>
                                <a href="alerts.php?read=<?php echo $alert['id']; ?>" class="btn btn-sm btn-outline" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            <a href="products.php?action=edit&id=<?php echo $alert['product_id']; ?>" class="btn btn-sm btn-info" title="View Product">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

