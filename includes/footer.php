<!-- Footer -->
<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <a href="<?= SITE_URL ?>/index.php" class="logo logo-sm">
                <span class="logo-icon">⬡</span>
                <span class="logo-text">Nexus<span class="logo-accent">Forum</span></span>
            </a>
            <p class="footer-tagline">The developer community for modern technologists.</p>
        </div>
        <div class="footer-links">
            <div class="footer-col">
                <h4>Community</h4>
                <a href="<?= SITE_URL ?>/pages/forum.php">Browse Forums</a>
                <a href="<?= SITE_URL ?>/pages/search.php">Search</a>
                <a href="<?= SITE_URL ?>/pages/new-thread.php">Start Discussion</a>
            </div>
            <div class="footer-col">
                <h4>Company</h4>
                <a href="#">About</a>
                <a href="#">Terms of Service</a>
                <a href="#">Privacy Policy</a>
            </div>
            <div class="footer-col">
                <h4>Resources</h4>
                <a href="#">API Docs</a>
                <a href="#">Status</a>
                <a href="#">Contact</a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>© 2024 NexusForum. All rights reserved.</span>
            <span class="footer-version">v<?= VERSION ?> · PHP <?= phpversion() ?></span>
        </div>
    </div>
</footer>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>