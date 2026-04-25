<?php
$pageTitle = 'Users';
require_once 'includes/header.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userId = (int) $_GET['delete'];
    // Prevent self-deletion
    if ($userId === getCurrentUserId()) {
        $error = 'You cannot delete your own account.';
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$userId])) {
            logActivity($pdo, getCurrentUserId(), 'delete', 'user', $userId, 'Deleted user ID: ' . $userId);
            $success = 'User deleted successfully.';
        } else {
            $error = 'Failed to delete user.';
        }
    }
}

// Handle Role Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['role'])) {
    $userId = (int) $_POST['user_id'];
    $role = in_array($_POST['role'], ['admin', 'manager', 'staff']) ? $_POST['role'] : 'staff';
    
    if ($userId === getCurrentUserId() && $role !== 'admin') {
        $error = 'You cannot remove your own admin privileges.';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        if ($stmt->execute([$role, $userId])) {
            logActivity($pdo, getCurrentUserId(), 'update', 'user', $userId, 'Changed role to: ' . $role);
            $success = 'User role updated successfully.';
        } else {
            $error = 'Failed to update user role.';
        }
    }
}

// Pagination
$page = (int) ($_GET['page'] ?? 1);
$perPage = 15;

$countStmt = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers = (int) $countStmt->fetchColumn();
$pagination = paginate($totalUsers, $page, $perPage);

// Get users
$stmt = $pdo->prepare("
    SELECT id, username, email, full_name, role, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$perPage, $pagination['offset']]);
$users = $stmt->fetchAll();
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users"></i> User Management</h2>
        <span class="badge badge-info"><?php echo $totalUsers; ?> users</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="7" class="text-center">No users found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <form method="POST" action="" style="display:inline-flex;gap:6px;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="role" class="form-control" style="min-width:100px;padding:4px 8px;font-size:0.875rem;" onchange="this.form.submit()">
                                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            <option value="manager" <?php echo $user['role'] === 'manager' ? 'selected' : ''; ?>>Manager</option>
                                            <option value="staff" <?php echo $user['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                        </select>
                                    </form>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                                <td class="actions">
                                    <?php if ($user['id'] !== getCurrentUserId()): ?>
                                        <a href="users.php?delete=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this user?')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">You</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pagination['totalPages'] > 1): ?>
        <div class="pagination" style="display:flex;justify-content:center;gap:8px;margin-top:16px;">
            <?php if ($pagination['hasPrev']): ?>
                <a href="users.php?page=<?php echo $pagination['page'] - 1; ?>" class="btn btn-sm btn-secondary">&laquo; Prev</a>
            <?php endif; ?>
            <span class="btn btn-sm" style="cursor:default;">Page <?php echo $pagination['page']; ?> of <?php echo $pagination['totalPages']; ?></span>
            <?php if ($pagination['hasNext']): ?>
                <a href="users.php?page=<?php echo $pagination['page'] + 1; ?>" class="btn btn-sm btn-secondary">Next &raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

