<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'Home';

// Get categories with thread/post counts
$categories = $conn->query("
    SELECT c.*, 
           COUNT(DISTINCT t.id) as thread_count,
           COUNT(DISTINCT p.id) as post_count,
           MAX(t.created_at) as last_activity
    FROM categories c
    LEFT JOIN threads t ON t.category_id = c.id
    LEFT JOIN posts p ON p.thread_id = t.id
    GROUP BY c.id
    ORDER BY c.sort_order ASC
");

// Get latest threads
$latest_threads = $conn->query("
    SELECT t.*, u.username, u.avatar, c.name as cat_name, c.slug as cat_slug, c.color as cat_color,
           (SELECT COUNT(*) FROM posts WHERE thread_id = t.id) as reply_count
    FROM threads t
    JOIN users u ON u.id = t.user_id
    JOIN categories c ON c.id = t.category_id
    ORDER BY t.created_at DESC
    LIMIT 8
");

// Stats
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM threads) as total_threads,
        (SELECT COUNT(*) FROM posts) as total_posts,
        (SELECT username FROM users ORDER BY joined_at DESC LIMIT 1) as newest_member
")->fetch_assoc();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-content">
            <div class="hero-badge">Developer Community</div>
            <h1 class="hero-title">Where developers<br><span class="gradient-text">think out loud.</span></h1>
            <p class="hero-sub">Join 12,847 developers discussing web development, security, DevOps, AI/ML, and everything in between. Real conversations, real solutions.</p>
            <div class="hero-cta">
                <?php if (!isLoggedIn()): ?>
                <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary btn-lg">Join the Community</a>
                <a href="<?= SITE_URL ?>/pages/forum.php" class="btn btn-ghost btn-lg">Browse Forums</a>
                <?php else: ?>
                <a href="<?= SITE_URL ?>/pages/new-thread.php" class="btn btn-primary btn-lg">Start a Discussion</a>
                <a href="<?= SITE_URL ?>/pages/forum.php" class="btn btn-ghost btn-lg">Browse Forums</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-stats">
            <div class="stat-card">
                <div class="stat-num"><?= formatNumber($stats['total_users']) ?></div>
                <div class="stat-label">Members</div>
            </div>
            <div class="stat-card">
                <div class="stat-num"><?= formatNumber($stats['total_threads']) ?></div>
                <div class="stat-label">Threads</div>
            </div>
            <div class="stat-card">
                <div class="stat-num"><?= formatNumber($stats['total_posts']) ?></div>
                <div class="stat-label">Replies</div>
            </div>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Browse Categories</h2>
            <a href="<?= SITE_URL ?>/pages/forum.php" class="section-link">View all →</a>
        </div>
        <div class="categories-grid">
            <?php while ($cat = $categories->fetch_assoc()): ?>
            <a href="<?= SITE_URL ?>/pages/forum.php?cat=<?= $cat['slug'] ?>" class="category-card">
                <div class="cat-icon-wrap" style="background: <?= $cat['color'] ?>18; color: <?= $cat['color'] ?>">
                    <?php 
                    $icons = [
                        'chat' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
                        'code' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
                        'shield' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
                        'server' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>',
                        'brain' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.5 2A2.5 2.5 0 0 1 12 4.5v15a2.5 2.5 0 0 1-4.96-.44 2.5 2.5 0 0 1-2.96-3.08 3 3 0 0 1-.34-5.58 2.5 2.5 0 0 1 1.32-4.24A2.5 2.5 0 0 1 9.5 2Z"/><path d="M14.5 2A2.5 2.5 0 0 0 12 4.5v15a2.5 2.5 0 0 0 4.96-.44 2.5 2.5 0 0 0 2.96-3.08 3 3 0 0 0 .34-5.58 2.5 2.5 0 0 0-1.32-4.24A2.5 2.5 0 0 0 14.5 2Z"/></svg>',
                        'briefcase' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>',
                    ];
                    echo $icons[$cat['icon']] ?? $icons['chat'];
                    ?>
                </div>
                <div class="cat-info">
                    <h3 class="cat-name" style="color: <?= $cat['color'] ?>"><?= htmlspecialchars($cat['name']) ?></h3>
                    <p class="cat-desc"><?= htmlspecialchars($cat['description']) ?></p>
                    <div class="cat-meta">
                        <span><?= formatNumber($cat['thread_count']) ?> threads</span>
                        <span>·</span>
                        <span><?= formatNumber($cat['post_count']) ?> posts</span>
                    </div>
                </div>
                <div class="cat-arrow">→</div>
            </a>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- Latest Threads -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Latest Discussions</h2>
            <a href="<?= SITE_URL ?>/pages/forum.php" class="section-link">View all →</a>
        </div>
        <div class="threads-list">
            <?php while ($thread = $latest_threads->fetch_assoc()): ?>
            <div class="thread-item">
                <div class="thread-avatar">
                    <img src="<?= UPLOAD_URL . $thread['avatar'] ?>" alt="">
                </div>
                <div class="thread-body">
                    <div class="thread-meta-top">
                        <span class="cat-badge" style="background: <?= $thread['cat_color'] ?>20; color: <?= $thread['cat_color'] ?>; border-color: <?= $thread['cat_color'] ?>40">
                            <?= htmlspecialchars($thread['cat_name']) ?>
                        </span>
                        <?php if ($thread['is_pinned']): ?>
                        <span class="badge-pin">📌 Pinned</span>
                        <?php endif; ?>
                    </div>
                    <a href="<?= SITE_URL ?>/pages/thread.php?id=<?= $thread['id'] ?>" class="thread-title">
                        <?= htmlspecialchars($thread['title']) ?>
                    </a>
                    <div class="thread-meta-bottom">
                        <span class="thread-author">
                            <a href="<?= SITE_URL ?>/pages/profile.php?id=<?= $thread['user_id'] ?>">
                                <?= htmlspecialchars($thread['username']) ?>
                            </a>
                        </span>
                        <span class="thread-time"><?= timeAgo($thread['created_at']) ?></span>
                        <span class="thread-stats">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <?= $thread['reply_count'] ?>
                        </span>
                        <span class="thread-stats">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <?= formatNumber($thread['views']) ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<?php if (!isLoggedIn()): ?>
<section class="cta-section">
    <div class="container cta-inner">
        <h2>Ready to join the conversation?</h2>
        <p>Create your free account and start connecting with thousands of developers today.</p>
        <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary btn-lg">Create Free Account</a>
    </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>