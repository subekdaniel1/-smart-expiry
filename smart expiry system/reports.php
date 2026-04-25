<?php
$pageTitle = 'Reports';
require_once 'includes/header.php';

// Date range filter
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-3 months'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get statistics
$stats = getDashboardStats($pdo, getCurrentUserId());
$wasteReport = getWasteReport($pdo, getCurrentUserId(), $startDate, $endDate . ' 23:59:59');
$categoryBreakdown = getCategoryBreakdown($pdo, getCurrentUserId());
$restockingSuggestions = getRestockingSuggestions($pdo, getCurrentUserId());

// Expiry trend (last 6 months)
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(expiry_date, '%Y-%m') as month,
        COUNT(*) as total_expiring,
        SUM(CASE WHEN expiry_date < CURDATE() THEN 1 ELSE 0 END) as total_expired
    FROM products
    WHERE user_id = ? AND expiry_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$stmt->execute([getCurrentUserId()]);
$expiryTrend = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
    </div>
    <div class="card-body">
        <!-- Summary Cards -->
        <div class="stats-grid">
            <div class="stat-card stat-primary">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_products']; ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            <div class="stat-card stat-success">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['active_products']; ?></h3>
                    <p>Active</p>
                </div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['expiring_soon']; ?></h3>
                    <p>Expiring Soon</p>
                </div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-info">
                    <h3><?php echo $stats['expired']; ?></h3>
                    <p>Expired</p>
                </div>
            </div>
            <div class="stat-card stat-info">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_value'], 2); ?></h3>
                    <p>Inventory Value</p>
                </div>
            </div>
            <div class="stat-card stat-secondary">
                <div class="stat-icon"><i class="fas fa-trash-alt"></i></div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_waste'], 2); ?></h3>
                    <p>Total Waste Loss</p>
                </div>
            </div>
        </div>

        <!-- Restocking Suggestions -->
        <div class="report-section">
            <h3><i class="fas fa-lightbulb"></i> Restocking Suggestions</h3>
            <?php if (empty($restockingSuggestions)): ?>
                <p class="text-muted">All categories are well-stocked.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Products</th>
                                <th>Total Stock</th>
                                <th>Avg Days Remaining</th>
                                <th>Suggestion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($restockingSuggestions as $suggestion): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($suggestion['category']); ?></td>
                                    <td><?php echo $suggestion['products_count']; ?></td>
                                    <td><?php echo number_format($suggestion['total_stock']); ?></td>
                                    <td><?php echo round($suggestion['avg_days_remaining'], 1); ?></td>
                                    <td>
                                        <?php if ($suggestion['avg_days_remaining'] < 14): ?>
                                            <span class="badge badge-danger">Urgent Restock Needed</span>
                                        <?php elseif ($suggestion['total_stock'] < 10): ?>
                                            <span class="badge badge-warning">Low Stock - Consider Restocking</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Restock Soon</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Category Breakdown -->
        <div class="report-section">
            <h3><i class="fas fa-pie-chart"></i> Category Breakdown</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Product Count</th>
                            <th>Total Quantity</th>
                            <th>Expired Items</th>
                            <th>Waste Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categoryBreakdown as $cat): 
                            $wasteRate = $cat['product_count'] > 0 ? round(($cat['expired_count'] / $cat['product_count']) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cat['category']); ?></td>
                                <td><?php echo $cat['product_count']; ?></td>
                                <td><?php echo number_format($cat['total_quantity']); ?></td>
                                <td><?php echo $cat['expired_count']; ?></td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress-fill <?php echo $wasteRate > 20 ? 'bg-danger' : ($wasteRate > 10 ? 'bg-warning' : 'bg-success'); ?>" 
                                             style="width: <?php echo min(100, $wasteRate); ?>%"></div>
                                        <span><?php echo $wasteRate; ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Expiry Trend Chart -->
        <div class="report-section">
            <h3><i class="fas fa-chart-line"></i> Expiry Trend (Last 6 Months)</h3>
            <?php if (empty($expiryTrend)): ?>
                <p class="text-muted">No expiry data available for the last 6 months.</p>
            <?php else: ?>
                <div style="max-width:100%;overflow-x:auto;">
                    <canvas id="expiryTrendChart" width="800" height="300" style="width:100%;max-width:800px;height:300px;"></canvas>
                </div>
                <script>
                    var expiryTrendData = {
                        labels: [<?php echo implode(',', array_map(function($r) { return "'" . date('M Y', strtotime($r['month'] . '-01')) . "'"; }, $expiryTrend)); ?>],
                        data: [<?php echo implode(',', array_map(function($r) { return (int) $r['total_expiring']; }, $expiryTrend)); ?>],
                        colors: [<?php echo implode(',', array_map(function($r) { return $r['total_expired'] > 0 ? "'var(--danger)'" : "'var(--primary)'"; }, $expiryTrend)); ?>]
                    };
                </script>
            <?php endif; ?>
        </div>

        <!-- Waste Report -->
        <div class="report-section">
            <h3><i class="fas fa-history"></i> Waste History</h3>
            <form method="GET" class="filter-form">
                <input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
                <input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
                <button type="submit" class="btn btn-secondary">Filter</button>
            </form>
            
            <?php if (empty($wasteReport)): ?>
                <p class="text-muted">No waste recorded in this period.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Incidents</th>
                                <th>Quantity Wasted</th>
                                <th>Financial Loss</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totalLoss = 0;
                            $totalWasted = 0;
                            foreach ($wasteReport as $row): 
                                $totalLoss += $row['total_loss'];
                                $totalWasted += $row['total_wasted'];
                            ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($row['month'] . '-01')); ?></td>
                                    <td><?php echo $row['incidents']; ?></td>
                                    <td><?php echo number_format($row['total_wasted']); ?></td>
                                    <td class="text-danger"><?php echo number_format($row['total_loss'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-total">
                                <td><strong>Total</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($totalWasted); ?></strong></td>
                                <td class="text-danger"><strong><?php echo number_format($totalLoss, 2); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

