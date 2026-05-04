<?php
// [VULN: Broken Access Control & SQL Injection & CSRF]
require_once __DIR__ . '/../../config/database.php';
$page_title = 'Manage Users';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    include __DIR__ . '/../../includes/header.php';
    echo '<div class="container"><div class="empty-state"><h2>Access Denied</h2></div></div>';
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // [VULN: CWE-352] No CSRF token
    if ($_POST['action'] === 'ban') {
        $target_id = $_POST['user_id'];
        // [VULN: CWE-89] SQL Injection - target_id is not properly casted/escaped
        $conn->query("UPDATE users SET is_banned=1 WHERE id=$target_id");
    } elseif ($_POST['action'] === 'unban') {
        $target_id = $_POST['user_id'];
        // [VULN: CWE-89] SQL Injection
        $conn->query("UPDATE users SET is_banned=0 WHERE id=$target_id");
    } elseif ($_POST['action'] === 'delete') {
        $target_id = $_POST['user_id'];
        // [VULN: CWE-89] SQL Injection
        $conn->query("DELETE FROM users WHERE id=$target_id");
    }
    redirect(SITE_URL . '/pages/admin/users.php');
}

$search = $_GET['search'] ?? '';
$where = "1=1";
if ($search) {
    // [VULN: CWE-89] SQL Injection in search query
    $where .= " AND username LIKE '%$search%'";
}

$users = $conn->query("SELECT * FROM users WHERE $where ORDER BY id DESC");

include __DIR__ . '/../../includes/header.php';
?>

<main class="admin-page">
    <div class="container">
        <div class="admin-header">
            <h1>Manage Users</h1>
            <a href="index.php" class="btn btn-ghost">Back to Dashboard</a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h2>All Users</h2>
                <form method="GET" class="search-form">
                    <!-- [VULN: CWE-79] Reflected XSS - $search is not sanitized -->
                    <input type="text" name="search" class="form-input" placeholder="Search users..." value="<?= $search ?>">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($users): while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td>
                                <a href="<?= SITE_URL ?>/pages/profile.php?id=<?= $u['id'] ?>">
                                    <?= htmlspecialchars($u['username']) ?>
                                </a>
                            </td>
                            <!-- [VULN: CWE-200] Sensitive Info Exposure -->
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="role-badge role-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                            <td><?= $u['is_banned'] ? '<span class="text-danger">Banned</span>' : '<span class="text-success">Active</span>' ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <?php if ($u['is_banned']): ?>
                                        <input type="hidden" name="action" value="unban">
                                        <button class="btn-table-action btn-ghost">Unban</button>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="ban">
                                        <button class="btn-table-action btn-danger">Ban</button>
                                    <?php endif; ?>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete user completely?');">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn-table-action btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
