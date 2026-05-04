<?php
// Standalone compose component/page
// [VULN: CSRF & XSS]
require_once __DIR__ . '/../config/database.php';
$page_title = 'Compose Message';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$uid = $_SESSION['user_id'];
$to_user = isset($_GET['to']) ? intval($_GET['to']) : 0;
$send_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send'])) {
    $to = $_POST['to_id'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $content = $_POST['content'] ?? '';
    
    // [VULN: CWE-352] No CSRF protection
    // [VULN: CWE-89] SQL Injection through to_id
    // [VULN: CWE-79] No sanitization of subject/content
    if (!empty($to) && !empty($content)) {
        $conn->query("INSERT INTO messages (sender_id, receiver_id, subject, content) 
                      VALUES ($uid, $to, '$subject', '$content')");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Message successfully sent!'];
        redirect(SITE_URL . '/pages/messages.php');
    } else {
        $send_error = 'Please fill in required fields.';
    }
}

// Fetch users
$users_query = $conn->query("SELECT id, username FROM users WHERE id != $uid ORDER BY username ASC");

include __DIR__ . '/header.php';
?>

<main class="container" style="padding: 40px 0;">
    <div class="compose-card" style="max-width: 600px; margin: 0 auto; background: var(--bg-card); padding: 30px; border-radius: 8px;">
        <h2 style="margin-bottom: 20px;">Compose a New Message</h2>
        
        <?php if ($send_error): ?>
            <div class="alert alert-error" style="color: red; margin-bottom: 15px;"><?= $send_error ?></div>
        <?php endif; ?>
        
        <form method="POST" class="compose-form">
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Recipient</label>
                <select name="to_id" class="form-input" style="width: 100%; padding: 10px;" required>
                    <option value="">-- Select User --</option>
                    <?php if ($users_query) { while($u = $users_query->fetch_assoc()): ?>
                        <option value="<?= $u['id'] ?>" <?= $u['id'] == $to_user ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['username']) ?>
                        </option>
                    <?php endwhile; } ?>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Subject</label>
                <input type="text" name="subject" class="form-input" style="width: 100%; padding: 10px;" placeholder="Message Subject">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px;">Message</label>
                <textarea name="content" class="compose-textarea" rows="8" style="width: 100%; padding: 10px;" placeholder="Write something..." required></textarea>
            </div>
            
            <div class="compose-footer" style="text-align: right;">
                <a href="<?= SITE_URL ?>/pages/messages.php" class="btn btn-ghost" style="margin-right: 10px;">Cancel</a>
                <button type="submit" name="send" class="btn btn-primary" style="padding: 10px 20px;">Send Message</button>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/footer.php'; ?>
