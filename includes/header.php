<?php
// Ensure DB is connected
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - ' : '' ?><?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= SITE_URL ?>/index.php" class="logo">
                <span class="logo-icon">⬡</span>
                <span class="logo-text">Nexus<span class="logo-accent">Forum</span></span>
            </a>
            
            <button class="mobile-menu-btn" aria-label="Toggle menu">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            
            <nav class="site-nav">
                <a href="<?= SITE_URL ?>/pages/forum.php" class="nav-link">Forums</a>
                <a href="<?= SITE_URL ?>/pages/search.php" class="nav-link">Search</a>
                
                <?php if (isLoggedIn()): ?>
                    <a href="<?= SITE_URL ?>/pages/messages.php" class="nav-link">Messages</a>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="<?= SITE_URL ?>/pages/admin/index.php" class="nav-link" style="color: #ef4444;">Admin</a>
                    <?php endif; ?>
                    <a href="<?= SITE_URL ?>/pages/profile.php?id=<?= $_SESSION['user_id'] ?>" class="btn btn-ghost">Profile</a>
                    <a href="<?= SITE_URL ?>/pages/logout.php" class="btn btn-outline">Logout</a>
                <?php else: ?>
                    <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-ghost">Log In</a>
                    <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php if (isset($_SESSION['flash'])): ?>
        <div class="container">
            <div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?>" style="margin-top: 20px;">
                <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
            </div>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>