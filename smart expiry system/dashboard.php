<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

// Generate fresh alerts on page load
generateAlerts($pdo, getCurrentUserId());

// Get latest alerts
$latestAlerts = getUnreadAlerts($pdo, getCurrentUserId(), 5);
$stats = getDashboardStats($pdo, getCurrentUserId());

// Recent products (expiring first)
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name,
        DATEDIFF(p.expiry_date, CURDATE()) as days_remaining
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.user_id = ?
    ORDER BY p.expiry_date ASC
    LIMIT 10
");
$stmt->execute([getCurrentUserId()]);
$recentProducts = $stmt->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-box"></i>
        </div>
        <div class="stat-info">
            <h3 id="total-products"><?php echo $stats['total_products']; ?></h3>
            <p>Total Products</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <h3 id="active-products"><?php echo $stats['active_products']; ?></h3>
            <p>Active</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <h3 id="expiring-soon"><?php echo $stats['expiring_soon']; ?></h3>
            <p>Expiring Soon</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-info">
            <h3 id="expired-count"><?php echo $stats['expired']; ?></h3>
            <p>Expired</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-naira-sign"></i>
        </div>
        <div class="stat-info">
            <h3 id="inventory-value">₦<?php echo number_format($stats['total_value'], 2); ?></h3>
            <p>Inventory Value</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">
            <i class="fas fa-trash"></i>
        </div>
        <div class="stat-info">
            <h3 id="total-waste">₦<?php echo number_format($stats['total_waste'], 2); ?></h3>
            <p>Total Waste Loss</p>
        </div>
    </div>
</div>

<div class="quick-actions">
    <a href="products.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Product
    </a>
    <a href="inventory.php" class="btn btn-secondary">
        <i class="fas fa-warehouse"></i> View Inventory
    </a>
    <a href="reports.php" class="btn btn-success">
        <i class="fas fa-file-alt"></i> Generate Report
    </a>
    <a href="alerts.php" class="btn btn-warning">
        <i class="fas fa-bell"></i> View Alerts
        <?php if ($unreadAlerts > 0): ?>
            <span class="badge-count"><?php echo $unreadAlerts; ?></span>
        <?php endif; ?>
    </a>
</div>

<div class="dashboard-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-boxes"></i> Products Requiring Attention (FEFO)</h2>
            <a href="inventory.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($recentProducts)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No products in inventory. <a href="products.php?action=add">Add your first product</a>.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Batch</th>
                                <th>Category</th>
                                <th>Qty</th>
                                <th>Expires</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentProducts as $product): 
                                $status = getProductStatus($product['expiry_date'], $product['threshold_days']);
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['batch_number'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo $product['quantity'] . ' ' . $product['unit']; ?></td>
                                <td>
                                    <?php echo formatDate($product['expiry_date']); ?>
                                    <?php if ($product['days_remaining'] >= 0): ?>
                                        <small>(<?php echo $product['days_remaining']; ?> days)</small>
                                    <?php else: ?>
                                        <small class="text-danger">(<?php echo abs($product['days_remaining']); ?> days ago)</small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getStatusBadge($status); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-bell"></i> Recent Alerts</h2>
            <a href="alerts.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($latestAlerts)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No new alerts. All items are in good condition!</p>
                </div>
            <?php else: ?>
                <?php foreach ($latestAlerts as $alert): ?>
                <div class="alert-item <?php echo $alert['alert_type']; ?> <?php echo $alert['is_read'] ? '' : 'unread'; ?>" data-alert-id="<?php echo $alert['id']; ?>">
                    <div class="alert-icon">
                        <?php if ($alert['alert_type'] === 'expired'): ?>
                            <i class="fas fa-times-circle"></i>
                        <?php elseif ($alert['alert_type'] === 'expiring'): ?>
                            <i class="fas fa-clock"></i>
                        <?php else: ?>
                            <i class="fas fa-info-circle"></i>
                        <?php endif; ?>
                    </div>
                    <div class="alert-content">
                        <p><?php echo htmlspecialchars($alert['message']); ?></p>
                        <small><?php echo date('M d, H:i', strtotime($alert['created_at'])); ?></small>
                    </div>
                    <?php if (!$alert['is_read']): ?>
                    <div class="alert-actions">
                        <button class="btn btn-sm btn-secondary" onclick="markAlertRead(<?php echo $alert['id']; ?>)">Mark Read</button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

