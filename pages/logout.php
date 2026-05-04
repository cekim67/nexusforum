<?php
require_once __DIR__ . '/../config/database.php';
// [VULN: CWE-613] Session not properly invalidated - only unsets vars, doesn't destroy
// Should also: session_destroy() and clear cookie
session_unset();
// Missing: session_destroy();
// Missing: setcookie(session_name(), '', time()-3600, '/');
redirect(SITE_URL . '/index.php');
?>