<?php
require_once __DIR__ . '/../config/database.php';
$page_title = 'Messages';

if (!isLoggedIn()) redirect(SITE_URL . '/pages/login.php');

$uid = $_SESSION['user_id'];
$view_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$compose = isset($_GET['compose']);
$to_user = intval($_GET['to'] ?? 0);

// Handle send message
$send_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send'])) {
    $to      = intval($_POST['to_id'] ?? 0);
    $subject = $_POST['subject'] ?? '';
    $content = $_POST['content'] ?? '';
    
    // [VULN: CWE-352] No CSRF token check
    // [VULN: CWE-79] Content not sanitized - Stored XSS in messages
    
    if ($to && $content) {
        $content_safe = $conn->real_escape_string($content);
        $subject_safe = $conn->real_escape_string($subject);
        // [VULN: CWE-89] to_id not validated against users table before INSERT
        $conn->query("INSERT INTO messages (sender_id, receiver_id, subject, content) 
                      VALUES ($uid, $to, '$subject_safe', '$content_safe')");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Message sent!'];
        redirect(SITE_URL . '/pages/messages.php');
    } else {
        $send_error = 'Please fill in all required fields.';
    }
}

// Get inbox messages
$inbox = $conn->query("
    SELECT m.*, u.username as sender_name, u.avatar as sender_avatar
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.receiver_id = $uid
    ORDER BY m.sent_at DESC
");

// Get sent messages
$sent = $conn->query("
    SELECT m.*, u.username as receiver_name, u.avatar as receiver_avatar
    FROM messages m
    JOIN users u ON u.id = m.receiver_id
    WHERE m.sender_id = $uid
    ORDER BY m.sent_at DESC
");

// [VULN: CWE-639] IDOR - View any message by ID without authorization check
// Any logged-in user can read private messages of other users
// Exploit: /pages/messages.php?id=1 (reads admin messages)
$current_message = null;
if ($view_id) {
    // NO authorization check: doesn't verify message belongs to current user
    $msg_result = $conn->query("
        SELECT m.*, 
               s.username as sender_name, s.avatar as sender_avatar, s.id as sender_uid,
               r.username as receiver_name, r.avatar as receiver_avatar
        FROM messages m
        JOIN users s ON s.id = m.sender_id
        JOIN users r ON r.id = m.receiver_id
        WHERE m.id = $view_id
    ");
    // Should be: WHERE m.id = $view_id AND (m.receiver_id = $uid OR m.sender_id = $uid)
    
    if ($msg_result && $msg_result->num_rows > 0) {
        $current_message = $msg_result->fetch_assoc();
        // Mark as read (even if not your message - info leakage)
        $conn->query("UPDATE messages SET is_read=1 WHERE id=$view_id");
    }
}

// Get recipient info for compose
$compose_to = null;
if ($to_user) {
    // [VULN: CWE-200] Can enumerate any user ID to get their info
    $compose_to = $conn->query("SELECT id, username FROM users WHERE id=$to_user")->fetch_assoc();
}

// Get all users for compose dropdown
$all_users = $conn->query("SELECT id, username FROM users WHERE id != $uid ORDER BY username");

include __DIR__ . '/../includes/header.php';
?>

<main class="messages-page">
    <div class="container messages-layout">
        <!-- Sidebar -->
        <aside class="messages-sidebar">
            <a href="?compose=1" class="btn btn-primary btn-full compose-btn">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Compose
            </a>
            <nav class="msg-nav">
                <a href="?" class="msg-nav-item <?= !$compose && !$view_id ? 'active' : '' ?>">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                    Inbox
                    <?php
                    $unread = $conn->query("SELECT COUNT(*) as c FROM messages WHERE receiver_id=$uid AND is_read=0")->fetch_assoc()['c'];
                    if ($unread > 0):
                    ?>
                    <span class="badge"><?= $unread ?></span>
                    <?php endif; ?>
                </a>
                <a href="?sent=1" class="msg-nav-item">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Sent
                </a>
            </nav>

            <!-- Inbox list -->
            <div class="msg-list">
                <?php while ($msg = $inbox->fetch_assoc()): ?>
                <a href="?id=<?= $msg['id'] ?>" class="msg-list-item <?= $view_id == $msg['id'] ? 'active' : '' ?> <?= !$msg['is_read'] ? 'unread' : '' ?>">
                    <img src="<?= UPLOAD_URL . $msg['sender_avatar'] ?>" alt="" class="msg-mini-avatar">
                    <div class="msg-list-body">
                        <div class="msg-list-name"><?= htmlspecialchars($msg['sender_name']) ?></div>
                        <div class="msg-list-subject"><?= htmlspecialchars($msg['subject'] ?: 'No subject') ?></div>
                        <div class="msg-list-time"><?= timeAgo($msg['sent_at']) ?></div>
                    </div>
                    <?php if (!$msg['is_read']): ?><span class="unread-dot"></span><?php endif; ?>
                </a>
                <?php endwhile; ?>
            </div>
        </aside>

        <!-- Main panel -->
        <div class="messages-main">
            <?php if ($compose): ?>
            <!-- Compose -->
            <div class="compose-card">
                <h2>New Message</h2>
                <?php if ($send_error): ?>
                <div class="alert alert-error"><?= $send_error ?></div>
                <?php endif; ?>
                <!-- [VULN: CWE-352] No CSRF token -->
                <form method="POST" class="compose-form">
                    <div class="form-group">
                        <label>To</label>
                        <select name="to_id" class="form-input" required>
                            <option value="">Select recipient...</option>
                            <?php while ($u = $all_users->fetch_assoc()): ?>
                            <option value="<?= $u['id'] ?>" <?= $compose_to && $compose_to['id'] == $u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['username']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" class="form-input" placeholder="Message subject...">
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <!-- [VULN: CWE-79] No sanitization on message content (Stored XSS) -->
                        <textarea name="content" class="compose-textarea" rows="10" 
                                  placeholder="Write your message..." required></textarea>
                    </div>
                    <div class="compose-footer">
                        <a href="?" class="btn btn-ghost">Cancel</a>
                        <button type="submit" name="send" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>

            <?php elseif ($current_message): ?>
            <!-- View message -->
            <div class="view-message-card">
                <div class="msg-view-header">
                    <h2><?= htmlspecialchars($current_message['subject'] ?: 'No Subject') ?></h2>
                    <div class="msg-view-meta">
                        <img src="<?= UPLOAD_URL . $current_message['sender_avatar'] ?>" alt="" class="msg-mini-avatar">
                        <span>From <strong><?= htmlspecialchars($current_message['sender_name']) ?></strong></span>
                        <span>→</span>
                        <span>To <strong><?= htmlspecialchars($current_message['receiver_name']) ?></strong></span>
                        <span class="msg-date"><?= date('M j, Y H:i', strtotime($current_message['sent_at'])) ?></span>
                    </div>
                </div>
                <div class="msg-view-body">
                    <!-- [VULN: CWE-79] Stored XSS - message content rendered without escaping -->
                    <?= nl2br($current_message['content']) ?>
                </div>
                <div class="msg-view-actions">
                    <a href="?compose=1&to=<?= $current_message['sender_uid'] ?>" class="btn btn-primary">Reply</a>
                    <a href="?" class="btn btn-ghost">Back to Inbox</a>
                </div>
            </div>

            <?php else: ?>
            <!-- Inbox empty state -->
            <div class="empty-state">
                <div class="empty-icon">✉️</div>
                <h3>Your Messages</h3>
                <p>Select a conversation from the sidebar or compose a new message.</p>
                <a href="?compose=1" class="btn btn-primary">Compose Message</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>