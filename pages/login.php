<?php
require_once __DIR__ . '/../config/database.php';
$page_title = 'Sign In';

if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // [VULN: CWE-89] SQL Injection - user input directly concatenated into query
        // Bypass with: username = ' OR '1'='1' -- 
        // Or: username = admin'--
        $hashed = md5($password); // [VULN: CWE-916] Weak MD5 hashing, no salt
        $query = "SELECT * FROM users WHERE username='$username' AND password='$hashed'";
        
        $result = $conn->query($query);

        // [VULN: CWE-209] Query error exposed to user
        if ($conn->error) {
            $error = "Database error: " . $conn->error . "<br><code>$query</code>";
        } elseif ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if ($user['is_banned']) {
                $error = 'Your account has been suspended. Contact support.';
            } else {
                // [VULN: CWE-384] Session not regenerated on login - Session Fixation
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email']    = $user['email'];
                $_SESSION['role']     = $user['role'];
                $_SESSION['avatar']   = $user['avatar'];

                // Update last_seen
                $conn->query("UPDATE users SET last_seen=NOW() WHERE id=" . $user['id']);

                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Welcome back, ' . htmlspecialchars($user['username']) . '!'];
                redirect(SITE_URL . '/index.php');
            }
        } else {
            // [VULN: CWE-204] Username enumeration possible via timing
            $error = 'Invalid username or password.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<main class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">⬡</div>
                <h1>Welcome back</h1>
                <p>Sign in to your NexusForum account</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <?= $error ?>
            </div>
            <?php endif; ?>

            <!-- [VULN: CWE-352] No CSRF token in form -->
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-input" 
                           placeholder="Enter your username"
                           value="<?= htmlspecialchars($username ?? '') ?>"
                           autocomplete="username"
                           required>
                </div>
                <div class="form-group">
                    <label for="password">
                        Password
                        <a href="#" class="label-link">Forgot password?</a>
                    </label>
                    <div class="input-wrap">
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-input" 
                               placeholder="Enter your password"
                               autocomplete="current-password"
                               required>
                        <button type="button" class="toggle-pw" onclick="togglePassword()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="eyeIcon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Keep me signed in</label>
                </div>
                <!-- [VULN: No rate limiting - brute force possible] -->
                <button type="submit" class="btn btn-primary btn-full">Sign In</button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="<?= SITE_URL ?>/pages/register.php">Create one free →</a>
            </div>

            <!-- Demo credentials hint (common in test environments) -->
            <div class="demo-hint">
                <span>Demo: </span>
                <code>admin</code> / <code>admin123</code>
            </div>
        </div>
    </div>
</main>

<script>
function togglePassword() {
    const pw = document.getElementById('password');
    pw.type = pw.type === 'password' ? 'text' : 'password';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>