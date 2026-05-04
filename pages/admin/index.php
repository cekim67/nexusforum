<?php
require_once __DIR__ . '/../../config/database.php';
$page_title = 'Admin Panel';

// [VULN: CWE-285] Broken Access Control
// Only checks session role but doesn't verify from DB - can be bypassed with session manipulation
// Also: no re-authentication required for sensitive admin actions
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    // [VULN: CWE-209] Reveals that admin panel exists at this URL
    http_response_code(403);
    include __DIR__ . '/../../includes/header.php';
    echo '<div class="container"><div class="empty-state"><h2>Access Denied</h2><p>You need admin privileges to access this area.</p></div></div>';
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

// Handle user actions (no CSRF protection)
// [VULN: CWE-352] No CSRF token on admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ban_user'])) {
        $target_id = intval($_POST['user_id']);
        // [VULN: No protection against banning self or other admins]
        $conn->query("UPDATE users SET is_banned=1 WHERE id=$target_id");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'User banned.'];
    }
    if (isset($_POST['delete_thread'])) {
        $tid = intval($_POST['thread_id']);
        // [VULN: CWE-89] if intval removed: SQL injection
        $conn->query("DELETE FROM posts WHERE thread_id=$tid");
        $conn->query("DELETE FROM threads WHERE id=$tid");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Thread deleted.'];
    }
    redirect(SITE_URL . '/pages/admin/index.php');
}

// Stats
$stats = [
    'users'   => $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'],
    'threads' => $conn->query("SELECT COUNT(*) as c FROM threads")->fetch_assoc()['c'],
    'posts'   => $conn->query("SELECT COUNT(*) as c FROM posts")->fetch_assoc()['c'],
    'banned'  => $conn->query("SELECT COUNT(*) as c FROM users WHERE is_banned=1")->fetch_assoc()['c'],
];

// Recent users
$recent_users = $conn->query("SELECT * FROM users ORDER BY joined_at DESC LIMIT 10");

// Recent threads
$recent_threads = $conn->query("
    SELECT t.*, u.username FROM threads t 
    JOIN users u ON u.id = t.user_id 
    ORDER BY t.created_at DESC LIMIT 10
");

include __DIR__ . '/../../includes/header.php';
?>

<main class="admin-page">
    <div class="container">
        <div class="admin-header">
            <h1>⚙️ Admin Panel</h1>
            <div class="admin-badge">Administrator</div>
        </div>

        <!-- Stats -->
        <div class="admin-stats">
            <div class="admin-stat">
                <div class="admin-stat-num"><?= number_format($stats['users']) ?></div>
                <div class="admin-stat-label">Total Users</div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-num"><?= number_format($stats['threads']) ?></div>
                <div class="admin-stat-label">Threads</div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-num"><?= number_format($stats['posts']) ?></div>
                <div class="admin-stat-label">Posts</div>
            </div>
            <div class="admin-stat admin-stat-warn">
                <div class="admin-stat-num"><?= $stats['banned'] ?></div>
                <div class="admin-stat-label">Banned Users</div>
            </div>
        </div>

        <div class="admin-grid">
            <!-- Users table -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2>Recent Users</h2>
                    <a href="users.php" class="btn btn-ghost btn-sm">View All</a>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $recent_users->fetch_assoc()): ?>
                            <tr class="<?= $u['is_banned'] ? 'row-banned' : '' ?>">
                                <td><?= $u['id'] ?></td>
                                <td>
                                    <a href="<?= SITE_URL ?>/pages/profile.php?id=<?= $u['id'] ?>">
                                        <?= htmlspecialchars($u['username']) ?>
                                    </a>
                                </td>
                                <!-- [VULN: CWE-200] All emails visible in admin - no redaction -->
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><span class="role-badge role-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                                <td><?= date('M j, Y', strtotime($u['joined_at'])) ?></td>
                                <td>
                                    <?php if (!$u['is_banned'] && $u['id'] != $_SESSION['user_id']): ?>
                                    <!-- [VULN: CWE-352] No CSRF token on ban action -->
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button type="submit" name="ban_user" class="btn-table-action btn-danger"
                                                onclick="return confirm('Ban this user?')">Ban</button>
                                    </form>
                                    <?php elseif ($u['is_banned']): ?>
                                    <span class="text-muted">Banned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Threads table -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2>Recent Threads</h2>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($t = $recent_threads->fetch_assoc()): ?>
                            <tr>
                                <td><?= $t['id'] ?></td>
                                <td>
                                    <a href="<?= SITE_URL ?>/pages/thread.php?id=<?= $t['id'] ?>">
                                        <?= htmlspecialchars(substr($t['title'], 0, 40)) ?>...
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($t['username']) ?></td>
                                <td><?= timeAgo($t['created_at']) ?></td>
                                <td>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                        <button type="submit" name="delete_thread" class="btn-table-action btn-danger"
                                                onclick="return confirm('Delete this thread and all its posts?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- System info (sensitive data exposure) -->
        <!-- [VULN: CWE-200] System information disclosed -->
        <div class="admin-card admin-sysinfo">
            <h2>System Information</h2>
            <div class="sysinfo-grid">
                <div><span>PHP Version</span><code><?= phpversion() ?></code></div>
                <div><span>Server</span><code><?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?></code></div>
                <div><span>DB Host</span><code><?= DB_HOST ?></code></div>
                <div><span>DB Name</span><code><?= DB_NAME ?></code></div>
                <div><span>DB User</span><code><?= DB_USER ?></code></div>
                <div><span>Upload Dir</span><code><?= UPLOAD_DIR ?></code></div>
                <div><span>Document Root</span><code><?= $_SERVER['DOCUMENT_ROOT'] ?? 'N/A' ?></code></div>
                <div><span>App Version</span><code><?= VERSION ?></code></div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../../includes/footer.php'; ?>