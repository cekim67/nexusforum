<?php
require_once __DIR__ . '/../config/database.php';
$page_title = 'Search';

$query = $_GET['q'] ?? '';
$type  = $_GET['type'] ?? 'threads';
$results = [];
$search_time = 0;

if ($query !== '') {
    $start = microtime(true);
    
    if ($type === 'threads') {
        // [VULN: CWE-89] SQL Injection - LIKE query with raw user input
        // Payload: %' UNION SELECT id,username,password,email,5,6,7,8,9,10,11 FROM users -- 
        $sql = "SELECT t.id, t.title, t.content, t.created_at, t.views,
                       u.username, u.avatar, c.name as cat_name, c.slug as cat_slug, c.color as cat_color,
                       (SELECT COUNT(*) FROM posts WHERE thread_id = t.id) as reply_count
                FROM threads t
                JOIN users u ON u.id = t.user_id
                JOIN categories c ON c.id = t.category_id
                WHERE t.title LIKE '%$query%' OR t.content LIKE '%$query%'
                ORDER BY t.created_at DESC
                LIMIT 20";
        
        $result = $conn->query($sql);
        // [VULN: CWE-209] SQL error exposed
        if ($conn->error) {
            echo "<div class='alert alert-error'>Query error: " . $conn->error . "</div>";
        }
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
    } else {
        // Search users
        // [VULN: CWE-89] SQL Injection
        $sql = "SELECT id, username, email, avatar, bio, role, reputation, joined_at
                FROM users
                WHERE username LIKE '%$query%' OR email LIKE '%$query%'
                LIMIT 20";
        $result = $conn->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
    }
    
    $search_time = round((microtime(true) - $start) * 1000, 1);
}

include __DIR__ . '/../includes/header.php';
?>

<main class="search-page">
    <div class="container">
        <div class="search-hero">
            <h1>Search NexusForum</h1>
            <!-- [VULN: CWE-352] No CSRF token -->
            <form method="GET" class="search-big-form">
                <div class="search-big-wrap">
                    <svg class="search-big-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <!-- [VULN: CWE-79] Reflected XSS - value reflected without encoding -->
                    <!-- Payload in GET: ?q=<script>alert(document.cookie)</script> -->
                    <input type="text" 
                           name="q" 
                           class="search-big-input" 
                           placeholder="Search threads, users, topics..."
                           value="<?= $query /* NO htmlspecialchars - Reflected XSS */ ?>">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
                <div class="search-type-tabs">
                    <label class="type-tab <?= $type === 'threads' ? 'active' : '' ?>">
                        <input type="radio" name="type" value="threads" <?= $type === 'threads' ? 'checked' : '' ?>>
                        Threads
                    </label>
                    <label class="type-tab <?= $type === 'users' ? 'active' : '' ?>">
                        <input type="radio" name="type" value="users" <?= $type === 'users' ? 'checked' : '' ?>>
                        Users
                    </label>
                </div>
            </form>
        </div>

        <?php if ($query !== ''): ?>
        <div class="search-results-header">
            <!-- [VULN: CWE-79] Query reflected in results count text - Reflected XSS -->
            <p>Showing <strong><?= count($results) ?></strong> results for "<em><?= $query ?></em>" <span class="search-time">(<?= $search_time ?>ms)</span></p>
        </div>

        <?php if (empty($results)): ?>
        <div class="empty-state">
            <div class="empty-icon">🔍</div>
            <h3>No results found</h3>
            <!-- [VULN: CWE-79] Reflected XSS in "no results" message -->
            <p>We couldn't find anything matching "<?= $query ?>". Try a different search term.</p>
        </div>
        <?php else: ?>
        <div class="results-list">
            <?php if ($type === 'threads'): ?>
                <?php foreach ($results as $r): ?>
                <div class="result-card">
                    <div class="result-header">
                        <span class="cat-badge-sm" style="background: <?= $r['cat_color'] ?>20; color: <?= $r['cat_color'] ?>">
                            <?= htmlspecialchars($r['cat_name']) ?>
                        </span>
                        <span class="result-meta"><?= timeAgo($r['created_at']) ?> · <?= formatNumber($r['views']) ?> views · <?= $r['reply_count'] ?> replies</span>
                    </div>
                    <a href="<?= SITE_URL ?>/pages/thread.php?id=<?= $r['id'] ?>" class="result-title">
                        <?= htmlspecialchars($r['title']) ?>
                    </a>
                    <div class="result-excerpt">
                        <?= htmlspecialchars(substr(strip_tags($r['content']), 0, 200)) ?>...
                    </div>
                    <div class="result-author">
                        <img src="<?= UPLOAD_URL . $r['avatar'] ?>" alt="" class="result-avatar">
                        <a href="<?= SITE_URL ?>/pages/profile.php?id=<?= $r['user_id'] ?? '' ?>">
                            <?= htmlspecialchars($r['username']) ?>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="users-grid">
                <?php foreach ($results as $u): ?>
                <a href="<?= SITE_URL ?>/pages/profile.php?id=<?= $u['id'] ?>" class="user-card">
                    <img src="<?= UPLOAD_URL . $u['avatar'] ?>" alt="" class="user-card-avatar">
                    <div class="user-card-info">
                        <!-- [VULN: CWE-200] Email exposed in user search -->
                        <div class="user-card-name"><?= htmlspecialchars($u['username']) ?></div>
                        <div class="user-card-email"><?= htmlspecialchars($u['email']) ?></div>
                        <div class="user-card-role"><?= ucfirst($u['role']) ?></div>
                        <div class="user-card-rep">⚡ <?= number_format($u['reputation']) ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- Search suggestions -->
        <div class="search-suggestions">
            <h3>Popular topics</h3>
            <div class="tag-cloud">
                <?php
                $popular = ['security', 'javascript', 'python', 'docker', 'api', 'react', 'kubernetes', 'machine learning', 'sql', 'devops'];
                foreach ($popular as $tag):
                ?>
                <a href="?q=<?= urlencode($tag) ?>" class="tag-pill"><?= $tag ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>