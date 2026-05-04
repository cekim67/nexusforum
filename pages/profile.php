<?php
require_once __DIR__ . '/../config/database.php';

// [VULN: CWE-639] IDOR - can view any user profile, including private data
// [VULN: CWE-89] SQL Injection via id parameter
$profile_id = $_GET['id'] ?? (isLoggedIn() ? $_SESSION['user_id'] : 0);
$profile_id = intval($profile_id);

if (!$profile_id) redirect(SITE_URL . '/pages/login.php');

// Get profile - no ownership check
$profile = $conn->query("SELECT * FROM users WHERE id = $profile_id")->fetch_assoc();

if (!$profile) {
    http_response_code(404);
    include __DIR__ . '/../includes/header.php';
    echo '<div class="container"><div class="empty-state"><h2>User not found</h2></div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$page_title = $profile['username'] . "'s Profile";
$is_own_profile = isLoggedIn() && $_SESSION['user_id'] == $profile_id;

$upload_error = '';
$update_error = '';
$update_success = '';

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    // [VULN: CWE-434] Unrestricted File Upload
    // Only checks file extension, not MIME type
    // Bypass: rename shell.php to shell.php.jpg or shell.jpg (double ext with server misconfig)
    // Or: shell.phtml, shell.php5, shell.shtml
    // Or: Change Content-Type header but keep .php extension
    
    $file = $_FILES['avatar'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($ext, $allowed_ext)) {
        $upload_error = 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP.';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $upload_error = 'File too large. Max 5MB.';
    } else {
        // [VULN: CWE-434] Original filename preserved - path traversal + overwrite
        // Attacker can upload: shell.php%00.jpg (null byte bypass on older PHP)
        // [VULN] No MIME type check with finfo_file()
        // [VULN] No image validation with getimagesize()
        $filename = $file['name']; // original filename kept!
        $dest = UPLOAD_DIR . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $conn->query("UPDATE users SET avatar='$filename' WHERE id=$profile_id");
            if ($is_own_profile) $_SESSION['avatar'] = $filename;
            $update_success = 'Avatar updated successfully!';
        } else {
            $upload_error = 'Upload failed.';
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    // [VULN: CWE-352] No CSRF token
    // [VULN: CWE-639] IDOR - any logged-in user can update any profile if they know the ID
    // Should check: $is_own_profile
    
    $bio      = $_POST['bio'] ?? '';
    $email    = $_POST['email'] ?? '';
    
    // [VULN: CWE-89] SQL Injection in UPDATE
    $bio_safe   = $conn->real_escape_string($bio);
    $email_safe = $conn->real_escape_string($email);
    
    $conn->query("UPDATE users SET bio='$bio_safe', email='$email_safe' WHERE id=$profile_id");
    // [VULN: CWE-209] Error exposed
    if ($conn->error) {
        $update_error = $conn->error;
    } else {
        $update_success = 'Profile updated!';
        $profile['bio']   = $bio;
        $profile['email'] = $email;
    }
}

// Get user's threads
$user_threads = $conn->query("
    SELECT t.id, t.title, t.created_at, t.views,
           c.name as cat_name, c.color as cat_color,
           (SELECT COUNT(*) FROM posts WHERE thread_id = t.id) as reply_count
    FROM threads t
    JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = $profile_id
    ORDER BY t.created_at DESC
    LIMIT 10
");

// Get user's posts count
$post_count = $conn->query("SELECT COUNT(*) as c FROM posts WHERE user_id=$profile_id")->fetch_assoc()['c'];

include __DIR__ . '/../includes/header.php';
?>

<main class="profile-page">
    <div class="container profile-layout">
        <!-- Profile card -->
        <div class="profile-hero">
            <div class="profile-cover"></div>
            <div class="profile-hero-inner">
                <div class="profile-avatar-wrap">
                    <img src="<?= UPLOAD_URL . $profile['avatar'] ?>" alt="" class="profile-avatar-lg" id="avatarPreview">
                    <?php if ($is_own_profile || (isLoggedIn() && $_SESSION['role'] === 'admin')): ?>
                    <label class="avatar-edit-btn" title="Change avatar">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <form method="POST" enctype="multipart/form-data" id="avatarForm">
                            <input type="file" name="avatar" accept="image/*" onchange="document.getElementById('avatarForm').submit()" style="display:none" id="avatarInput">
                        </form>
                    </label>
                    <?php endif; ?>
                </div>
                <div class="profile-hero-info">
                    <h1 class="profile-username"><?= htmlspecialchars($profile['username']) ?></h1>
                    <div class="profile-badges">
                        <span class="badge-role badge-<?= $profile['role'] ?>"><?= ucfirst($profile['role']) ?></span>
                        <?php if ($profile['is_banned']): ?><span class="badge-banned">Banned</span><?php endif; ?>
                    </div>
                    <p class="profile-bio"><?= htmlspecialchars($profile['bio'] ?? 'No bio yet.') ?></p>
                    <div class="profile-meta-row">
                        <span>📅 Joined <?= date('M Y', strtotime($profile['joined_at'])) ?></span>
                        <span>👁️ Last seen <?= timeAgo($profile['last_seen']) ?></span>
                        <span>📧 <?= htmlspecialchars($profile['email']) /* [VULN: CWE-200] Email visible to everyone */ ?></span>
                    </div>
                </div>
                <div class="profile-stats-row">
                    <div class="pstat">
                        <div class="pstat-num"><?= $user_threads->num_rows ?></div>
                        <div class="pstat-label">Threads</div>
                    </div>
                    <div class="pstat">
                        <div class="pstat-num"><?= $post_count ?></div>
                        <div class="pstat-label">Replies</div>
                    </div>
                    <div class="pstat">
                        <div class="pstat-num">⚡ <?= number_format($profile['reputation']) ?></div>
                        <div class="pstat-label">Reputation</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="profile-body">
            <div class="profile-tabs">
                <button class="ptab active" onclick="showTab('threads')">Threads</button>
                <?php if ($is_own_profile || (isLoggedIn() && $_SESSION['role'] === 'admin')): ?>
                <button class="ptab" onclick="showTab('settings')">Settings</button>
                <?php endif; ?>
            </div>

            <!-- Threads tab -->
            <div class="ptab-content" id="tab-threads">
                <?php if ($upload_error): ?>
                <div class="alert alert-error"><?= $upload_error ?></div>
                <?php endif; ?>
                <?php if ($update_success): ?>
                <div class="alert alert-success"><?= $update_success ?></div>
                <?php endif; ?>

                <div class="threads-list">
                    <?php while ($t = $user_threads->fetch_assoc()): ?>
                    <div class="thread-item">
                        <div class="thread-body">
                            <div class="thread-meta-top">
                                <span class="cat-badge-sm" style="background: <?= $t['cat_color'] ?>20; color: <?= $t['cat_color'] ?>">
                                    <?= htmlspecialchars($t['cat_name']) ?>
                                </span>
                            </div>
                            <a href="<?= SITE_URL ?>/pages/thread.php?id=<?= $t['id'] ?>" class="thread-title">
                                <?= htmlspecialchars($t['title']) ?>
                            </a>
                            <div class="thread-meta-bottom">
                                <span><?= timeAgo($t['created_at']) ?></span>
                                <span>·</span>
                                <span><?= $t['reply_count'] ?> replies</span>
                                <span>·</span>
                                <span><?= formatNumber($t['views']) ?> views</span>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Settings tab -->
            <?php if ($is_own_profile || (isLoggedIn() && $_SESSION['role'] === 'admin')): ?>
            <div class="ptab-content hidden" id="tab-settings">
                <!-- [VULN: CWE-352] No CSRF token in settings form -->
                <form method="POST" class="settings-form">
                    <?php if ($update_error): ?>
                    <div class="alert alert-error"><?= $update_error ?></div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-input" 
                               value="<?= htmlspecialchars($profile['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" class="form-input" rows="4" 
                                  placeholder="Tell us about yourself..."><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function showTab(name) {
    document.querySelectorAll('.ptab-content').forEach(t => t.classList.add('hidden'));
    document.querySelectorAll('.ptab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + name).classList.remove('hidden');
    event.target.classList.add('active');
}

// Avatar preview
document.getElementById('avatarInput')?.addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('avatarPreview').src = e.target.result;
        reader.readAsDataURL(file);
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>