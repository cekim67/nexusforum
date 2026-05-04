<?php
require_once __DIR__ . '/../config/database.php';
$page_title = 'Create Account';

if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // [VULN: CWE-89] SQL Injection in duplicate check
        $check = $conn->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
        
        if ($check && $check->num_rows > 0) {
            $error = 'Username or email already taken.';
        } else {
            // [VULN: CWE-916] MD5 without salt - rainbow table vulnerable
            $hashed = md5($password);
            
            // [VULN: CWE-79] Username NOT sanitized before INSERT - Stored XSS
            // Payload: <script>alert('XSS')</script>
            // [VULN: CWE-89] SQL Injection in INSERT
            $query = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$hashed')";
            
            if ($conn->query($query)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Account created! You can now sign in.'];
                redirect(SITE_URL . '/pages/login.php');
            } else {
                // [VULN: CWE-209] DB error exposed
                $error = 'Registration failed: ' . $conn->error;
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<main class="auth-page">
    <div class="auth-container">
        <div class="auth-card auth-card-wide">
            <div class="auth-header">
                <div class="auth-logo">⬡</div>
                <h1>Join NexusForum</h1>
                <p>Create your free account and start contributing</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>

            <!-- [VULN: CWE-352] No CSRF token -->
            <form method="POST" class="auth-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-input"
                               placeholder="Choose a username"
                               value="<?= htmlspecialchars($username ?? '') ?>"
                               minlength="3" maxlength="30" required>
                        <span class="form-hint">3–30 characters, letters and numbers</span>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input"
                               placeholder="you@example.com"
                               value="<?= htmlspecialchars($email ?? '') ?>"
                               required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-input"
                               placeholder="Min. 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input"
                               placeholder="Repeat your password" required>
                    </div>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Create Account</button>
            </form>

            <!-- [VULN: CWE-598] Password visible in GET referrer if form method changed -->
            <div class="auth-footer">
                Already have an account? <a href="<?= SITE_URL ?>/pages/login.php">Sign in →</a>
            </div>

            <div class="perks-list">
                <div class="perk">✓ Free forever, no credit card</div>
                <div class="perk">✓ Access all forum categories</div>
                <div class="perk">✓ Private messaging</div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>