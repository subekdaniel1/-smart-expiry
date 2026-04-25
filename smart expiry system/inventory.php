<?php
$pageTitle = 'Inventory';
require_once 'includes/header.php';

// Update all product statuses
$stmt = $pdo->prepare("
    UPDATE products 
    SET status = CASE
        WHEN expiry_date < CURDATE() THEN 'expired'
        WHEN expiry_date <= DATE_ADD(CURDATE(), INTERVAL threshold_days DAY) THEN 'expiring'
        WHEN quantity <= 0 THEN 'depleted'
        ELSE 'active'
    END
    WHERE user_id = ?
");
$stmt->execute([getCurrentUserId()]);

// Get inventory with FEFO sorting (First Expiry, First Out)
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

$sql = "
    SELECT p.*, c.name as category_name,
        DATEDIFF(p.expiry_date, CURDATE()) as days_remaining
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.user_id = ? AND p.quantity > 0
";
$params = [getCurrentUserId()];

if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.batch_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($categoryFilter) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY p.expiry_date ASC, p.created_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inventory = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-warehouse"></i> Inventory (FEFO View)</h2>
        <span class="badge badge-info"><?php echo count($inventory); ?> items</span>
    </div>
    <div class="card-body">
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <input type="text" name="search" class="form-control" placeholder="Search inventory..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoryFilter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <?php if ($search || $categoryFilter): ?>
                    <a href="inventory.php" class="btn btn-outline">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="inventory-grid">
            <?php if (empty($inventory)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No items in inventory.</p>
                </div>
            <?php else: ?>
                <?php foreach ($inventory as $item): 
                    $daysLeft = (int) $item['days_remaining'];
                    $cardClass = 'inventory-card';
                    $priority = '';
                    if ($daysLeft < 0) {
                        $cardClass .= ' card-expired';
                        $priority = '<span class="priority-badge priority-high">REMOVE NOW</span>';
                    } elseif ($daysLeft <= 3) {
                        $cardClass .= ' card-critical';
                        $priority = '<span class="priority-badge priority-high">USE NOW</span>';
                    } elseif ($daysLeft <= $item['threshold_days']) {
                        $cardClass .= ' card-warning';
                        $priority = '<span class="priority-badge priority-medium">USE SOON</span>';
                    } else {
                        $cardClass .= ' card-good';
                        $priority = '<span class="priority-badge priority-low">OK</span>';
                    }
                ?>
                    <div class="<?php echo $cardClass; ?>">
                        <div class="card-priority"><?php echo $priority; ?></div>
                        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                        <div class="card-meta">
                            <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($item['category_name'] ?? 'Uncategorized'); ?></span>
                            <span><i class="fas fa-barcode"></i> <?php echo htmlspecialchars($item['batch_number'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="card-stats">
                            <div class="stat">
                                <span class="stat-value"><?php echo $item['quantity']; ?></span>
                                <span class="stat-label"><?php echo $item['unit']; ?></span>
                            </div>
                            <div class="stat">
                                <span class="stat-value <?php echo $daysLeft < 0 ? 'text-danger' : ($daysLeft <= 3 ? 'text-warning' : 'text-success'); ?>">
                                    <?php echo $daysLeft < 0 ? abs($daysLeft) . 'd ago' : $daysLeft . 'd'; ?>
                                </span>
                                <span class="stat-label">remaining</span>
                            </div>
                            <div class="stat">
                                <span class="stat-value"><?php echo formatDate($item['expiry_date']); ?></span>
                                <span class="stat-label">expires</span>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="products.php?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-info">Edit</a>
                            <?php if ($daysLeft < 0): ?>
                                <a href="products.php?delete=<?php echo $item['id']; ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Remove expired product from inventory?')">Remove</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

