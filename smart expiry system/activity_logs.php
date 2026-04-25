<?php
$pageTitle = 'Activity Logs';
require_once 'includes/header.php';
requireAdmin();

// Pagination
$page = (int) ($_GET['page'] ?? 1);
$perPage = 20;

$countStmt = $pdo->query("SELECT COUNT(*) FROM activity_logs");
$totalLogs = (int) $countStmt->fetchColumn();
$pagination = paginate($totalLogs, $page, $perPage);

// Get activity logs with user info
$stmt = $pdo->prepare("
    SELECT al.*, u.username, u.full_name
    FROM activity_logs al
    JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$perPage, $pagination['offset']]);
$logs = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list-alt"></i> Activity Logs</h2>
        <span class="badge badge-info"><?php echo $totalLogs; ?> records</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center">No activity logs found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($log['full_name']); ?></strong>
                                    <br><small class="text-muted">@<?php echo htmlspecialchars($log['username']); ?></small>
                                </td>
                                <td><span class="badge badge-info"><?php echo ucfirst($log['action']); ?></span></td>
                                <td><?php echo ucfirst($log['entity_type']); ?> #<?php echo $log['entity_id'] ?? '-'; ?></td>
                                <td><?php echo htmlspecialchars($log['details'] ?? '-'); ?></td>
                                <td><code><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pagination['totalPages'] > 1): ?>
        <div class="pagination" style="display:flex;justify-content:center;gap:8px;margin-top:16px;">
            <?php if ($pagination['hasPrev']): ?>
                <a href="activity_logs.php?page=<?php echo $pagination['page'] - 1; ?>" class="btn btn-sm btn-secondary">&laquo; Prev</a>
            <?php endif; ?>
            <span class="btn btn-sm" style="cursor:default;">Page <?php echo $pagination['page']; ?> of <?php echo $pagination['totalPages']; ?></span>
            <?php if ($pagination['hasNext']): ?>
                <a href="activity_logs.php?page=<?php echo $pagination['page'] + 1; ?>" class="btn btn-sm btn-secondary">Next &raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

