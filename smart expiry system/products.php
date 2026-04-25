<?php
$pageTitle = 'Products';
require_once 'includes/header.php';

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $productId = (int) $_GET['delete'];
    $product = getProductById($pdo, $productId, getCurrentUserId());
    if ($product) {
        // Log to waste if expired
        if ($product['status'] === 'expired') {
            $stmt = $pdo->prepare("
                INSERT INTO waste_logs (user_id, product_id, product_name, category_id, quantity_wasted, unit, expiry_date, potential_loss, reason)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'expired')
            ");
            $stmt->execute([
                getCurrentUserId(), $productId, $product['name'], $product['category_id'],
                $product['quantity'], $product['unit'], $product['expiry_date'],
                $product['quantity'] * $product['purchase_price']
            ]);
        }
        
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$productId, getCurrentUserId()])) {
            logActivity($pdo, getCurrentUserId(), 'delete', 'product', $productId, 'Deleted product: ' . $product['name']);
            $success = 'Product deleted successfully.';
        } else {
            $error = 'Failed to delete product.';
        }
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $categoryId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $batchNumber = sanitize($_POST['batch_number'] ?? '');
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $unit = sanitize($_POST['unit'] ?? 'pieces');
    $expiryDate = $_POST['expiry_date'] ?? '';
    $thresholdDays = (int) ($_POST['threshold_days'] ?? DEFAULT_EXPIRY_THRESHOLD);
    $purchasePrice = (float) ($_POST['purchase_price'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');
    
    $status = getProductStatus($expiryDate, $thresholdDays);
    
    if (empty($name) || empty($expiryDate)) {
        $error = 'Product name and expiry date are required.';
    } elseif ($quantity < 0) {
        $error = 'Quantity cannot be negative.';
    } else {
        if ($id) {
            // Update
            $stmt = $pdo->prepare("
                UPDATE products SET
                    name = ?, category_id = ?, batch_number = ?, quantity = ?, unit = ?,
                    expiry_date = ?, threshold_days = ?, purchase_price = ?, notes = ?, status = ?
                WHERE id = ? AND user_id = ?
            ");
            if ($stmt->execute([$name, $categoryId, $batchNumber, $quantity, $unit, $expiryDate, $thresholdDays, $purchasePrice, $notes, $status, $id, getCurrentUserId()])) {
                logActivity($pdo, getCurrentUserId(), 'update', 'product', $id, 'Updated product: ' . $name);
                $success = 'Product updated successfully.';
                $action = 'list';
            } else {
                $error = 'Failed to update product.';
            }
        } else {
            // Insert
            $stmt = $pdo->prepare("
                INSERT INTO products (user_id, category_id, name, batch_number, quantity, unit, expiry_date, threshold_days, purchase_price, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([getCurrentUserId(), $categoryId, $name, $batchNumber, $quantity, $unit, $expiryDate, $thresholdDays, $purchasePrice, $status, $notes])) {
                $newId = $pdo->lastInsertId();
                logActivity($pdo, getCurrentUserId(), 'create', 'product', $newId, 'Created product: ' . $name);
                $success = 'Product added successfully.';
                $action = 'list';
            } else {
                $error = 'Failed to add product.';
            }
        }
    }
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get product for editing
$editProduct = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editProduct = getProductById($pdo, (int) $_GET['id'], getCurrentUserId());
}

// Get products list
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$products = getProducts($pdo, getCurrentUserId(), $statusFilter, $search);
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

<div class="card">
    <div class="card-header">
        <h2><?php echo $action === 'edit' ? 'Edit Product' : 'Add New Product'; ?></h2>
        <a href="products.php" class="btn btn-secondary">Back to List</a>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <?php if ($editProduct): ?>
                <input type="hidden" name="id" value="<?php echo $editProduct['id']; ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Product Name *</label>
                    <input type="text" name="name" class="form-control" required 
                           value="<?php echo $editProduct['name'] ?? ''; ?>">
                </div>
                <div class="form-group col-md-6">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                <?php echo ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Batch Number</label>
                    <input type="text" name="batch_number" class="form-control" 
                           value="<?php echo $editProduct['batch_number'] ?? ''; ?>">
                </div>
                <div class="form-group col-md-4">
                    <label>Quantity *</label>
                    <input type="number" name="quantity" class="form-control" required min="0"
                           value="<?php echo $editProduct['quantity'] ?? 0; ?>">
                </div>
                <div class="form-group col-md-4">
                    <label>Unit</label>
                    <select name="unit" class="form-control">
                        <option value="pieces" <?php echo ($editProduct['unit'] ?? '') === 'pieces' ? 'selected' : ''; ?>>Pieces</option>
                        <option value="kg" <?php echo ($editProduct['unit'] ?? '') === 'kg' ? 'selected' : ''; ?>>Kilograms</option>
                        <option value="liters" <?php echo ($editProduct['unit'] ?? '') === 'liters' ? 'selected' : ''; ?>>Liters</option>
                        <option value="boxes" <?php echo ($editProduct['unit'] ?? '') === 'boxes' ? 'selected' : ''; ?>>Boxes</option>
                        <option value="bottles" <?php echo ($editProduct['unit'] ?? '') === 'bottles' ? 'selected' : ''; ?>>Bottles</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Expiry Date *</label>
                    <input type="date" name="expiry_date" class="form-control" required
                           value="<?php echo $editProduct['expiry_date'] ?? ''; ?>">
                </div>
                <div class="form-group col-md-4">
                    <label>Alert Threshold (Days)</label>
                    <input type="number" name="threshold_days" class="form-control" min="1" 
                           value="<?php echo $editProduct['threshold_days'] ?? DEFAULT_EXPIRY_THRESHOLD; ?>">
                </div>
                <div class="form-group col-md-4">
                    <label>Purchase Price (per unit)</label>
                    <input type="number" step="0.01" name="purchase_price" class="form-control" min="0"
                           value="<?php echo $editProduct['purchase_price'] ?? '0.00'; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control" rows="3"><?php echo $editProduct['notes'] ?? ''; ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary"><?php echo $action === 'edit' ? 'Update Product' : 'Add Product'; ?></button>
        </form>
    </div>
</div>

<?php else: ?>

<div class="card">
    <div class="card-header">
        <h2>Products</h2>
        <a href="products.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a>
    </div>
    <div class="card-body">
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <input type="text" name="search" class="form-control" placeholder="Search products..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="expiring" <?php echo $statusFilter === 'expiring' ? 'selected' : ''; ?>>Expiring Soon</option>
                    <option value="expired" <?php echo $statusFilter === 'expired' ? 'selected' : ''; ?>>Expired</option>
                    <option value="depleted" <?php echo $statusFilter === 'depleted' ? 'selected' : ''; ?>>Depleted</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <?php if ($search || $statusFilter): ?>
                    <a href="products.php" class="btn btn-outline">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Batch</th>
                        <th>Qty</th>
                        <th>Expires</th>
                        <th>Days Left</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="8" class="text-center">No products found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): 
                            $daysLeft = daysUntilExpiry($product['expiry_date']);
                            $rowClass = '';
                            if ($product['status'] === 'expired') $rowClass = 'row-danger';
                            elseif ($product['status'] === 'expiring') $rowClass = 'row-warning';
                        ?>
                            <tr class="<?php echo $rowClass; ?>">
                                <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo htmlspecialchars($product['batch_number'] ?? '-'); ?></td>
                                <td><?php echo $product['quantity'] . ' ' . $product['unit']; ?></td>
                                <td><?php echo formatDate($product['expiry_date']); ?></td>
                                <td>
                                    <?php if ($daysLeft < 0): ?>
                                        <span class="text-danger"><?php echo abs($daysLeft); ?> days ago</span>
                                    <?php elseif ($daysLeft === 0): ?>
                                        <span class="text-warning">Today</span>
                                    <?php else: ?>
                                        <span class="<?php echo $daysLeft <= $product['threshold_days'] ? 'text-warning' : 'text-success'; ?>">
                                            <?php echo $daysLeft; ?> days
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getStatusBadge($product['status']); ?></td>
                                <td class="actions">
                                    <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-info" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="products.php?delete=<?php echo $product['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this product?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

