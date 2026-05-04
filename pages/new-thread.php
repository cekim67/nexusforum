<?php
require_once __DIR__ . '/../config/database.php';
$page_title = 'New Thread';

if (!isLoggedIn()) redirect(SITE_URL . '/pages/login.php');

$categories = $conn->query("SELECT * FROM categories ORDER BY sort_order");

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [VULN: CWE-352] No CSRF token validation
    $title      = $_POST['title'] ?? '';
    $content    = $_POST['content'] ?? '';
    $cat_id     = intval($_POST['category_id'] ?? 0);

    if (!$title || !$content || !$cat_id) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($title) < 10) {
        $error = 'Title must be at least 10 characters.';
    } elseif (strlen($content) < 20) {
        $error = 'Content must be at least 20 characters.';
    } else {
        $uid = $_SESSION['user_id'];
        // [VULN: CWE-89] SQL Injection - no prepared statement
        // [VULN: CWE-79] Content not sanitized - Stored XSS 
        $title_safe   = $conn->real_escape_string($title);
        $content_safe = $conn->real_escape_string($content);
        
        $conn->query("INSERT INTO threads (category_id, user_id, title, content) 
                      VALUES ($cat_id, $uid, '$title_safe', '$content_safe')");
        
        $new_id = $conn->insert_id;
        $conn->query("UPDATE users SET reputation = reputation + 10 WHERE id = $uid");
        
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Thread created successfully!'];
        redirect(SITE_URL . "/pages/thread.php?id=$new_id");
    }
}

$selected_cat = $_GET['cat'] ?? '';
include __DIR__ . '/../includes/header.php';
?>

<main class="new-thread-page">
    <div class="container" style="max-width: 800px">
        <div class="page-header">
            <h1 class="page-title">Start a Discussion</h1>
            <p class="page-sub">Share your knowledge, ask a question, or start a conversation.</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <!-- [VULN: CWE-352] No CSRF hidden token -->
        <form method="POST" class="thread-form">
            <div class="form-group">
                <label for="category_id">Category <span class="required">*</span></label>
                <select name="category_id" id="category_id" class="form-input" required>
                    <option value="">Choose a category...</option>
                    <?php
                    $categories->data_seek(0);
                    while ($cat = $categories->fetch_assoc()):
                    ?>
                    <option value="<?= $cat['id'] ?>" 
                            <?= $selected_cat == $cat['slug'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="title">Thread Title <span class="required">*</span></label>
                <input type="text" 
                       id="title" 
                       name="title" 
                       class="form-input"
                       placeholder="Write a clear, descriptive title..."
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                       maxlength="255"
                       required>
                <span class="form-hint">Good titles are specific and describe the problem or topic clearly.</span>
            </div>

            <div class="form-group">
                <label for="content">Content <span class="required">*</span></label>
                <div class="editor-toolbar">
                    <button type="button" class="editor-btn" onclick="insertMd('**', '**')"><strong>B</strong></button>
                    <button type="button" class="editor-btn" onclick="insertMd('*', '*')"><em>I</em></button>
                    <button type="button" class="editor-btn" onclick="insertMd('`', '`')">Code</button>
                    <button type="button" class="editor-btn" onclick="insertMd('```\n', '\n```')">Block</button>
                    <button type="button" class="editor-btn" onclick="insertMd('> ', '')">Quote</button>
                </div>
                <textarea id="content" name="content" class="form-textarea" 
                          placeholder="Describe your topic in detail. Include code examples, error messages, or relevant context..."
                          rows="14" required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                <span class="form-hint">Markdown is supported. Be specific and detailed for better responses.</span>
            </div>

            <div class="form-actions">
                <a href="<?= SITE_URL ?>/pages/forum.php" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Post Thread
                </button>
            </div>
        </form>

        <!-- Guidelines -->
        <div class="post-guidelines">
            <h3>Community Guidelines</h3>
            <ul>
                <li>Be respectful and constructive in all discussions.</li>
                <li>Search before posting to avoid duplicate threads.</li>
                <li>Use a descriptive title that summarizes your post.</li>
                <li>Include relevant code, errors, and context.</li>
                <li>Tag your posts appropriately for better visibility.</li>
            </ul>
        </div>
    </div>
</main>

<script>
function insertMd(before, after) {
    const ta = document.getElementById('content');
    const start = ta.selectionStart;
    const end = ta.selectionEnd;
    const selected = ta.value.substring(start, end);
    ta.value = ta.value.substring(0, start) + before + selected + after + ta.value.substring(end);
    ta.focus();
    ta.selectionStart = start + before.length;
    ta.selectionEnd = end + before.length;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>