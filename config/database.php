<?php
// ============================================================
// NexusForum - Database Configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nexusforum');
define('SITE_NAME', 'NexusForum');
define('SITE_URL', 'http://localhost/nexusforum');
define('UPLOAD_DIR', __DIR__ . '/../uploads/avatars/');
define('UPLOAD_URL', SITE_URL . '/uploads/avatars/');
define('VERSION', '2.4.1');

// [VULN: CWE-209] Verbose error reporting enabled - exposes stack traces & DB info
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection
// [VULN: CWE-798] Hardcoded credentials in source code
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    // [VULN: CWE-209] Full DB error details exposed to user
    die("<b>Database Connection Error:</b> " . $conn->connect_error . 
        "<br><small>Host: " . DB_HOST . " | DB: " . DB_NAME . "</small>");
}

$conn->set_charset("utf8mb4");

// Session configuration
// [VULN: CWE-614] Session cookie not marked Secure
// [VULN: CWE-1004] HttpOnly flag not set
session_start();

// Helper: Check if logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Helper: Redirect
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Helper: Time ago
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->d == 0) {
        if ($diff->h == 0) {
            if ($diff->i == 0) return "just now";
            return $diff->i . "m ago";
        }
        return $diff->h . "h ago";
    }
    if ($diff->d < 7) return $diff->d . "d ago";
    if ($diff->d < 30) return floor($diff->d / 7) . "w ago";
    return $ago->format('M j, Y');
}

// Helper: Format number
function formatNumber($n) {
    if ($n >= 1000) return round($n / 1000, 1) . 'k';
    return $n;
}
?>