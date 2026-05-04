<?php
// NexusForum REST API v1
// [VULN: CWE-306] No authentication required for sensitive endpoints
// [VULN: CWE-200] Sensitive data returned (hashed passwords, emails, internal IDs)

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // [VULN: CWE-942] Wildcard CORS
header('X-Powered-By: NexusForum API v1.0 (PHP ' . phpversion() . ')'); // [VULN: CWE-200] Version disclosure

$action = $_GET['action'] ?? 'user';
$id     = $_GET['id'] ?? null;

// Route
switch ($action) {

    case 'user':
        // [VULN: CWE-639] IDOR - returns ANY user's data without auth
        // [VULN: CWE-200] Returns password hash, email, internal data
        // Exploit: /api/user.php?action=user&id=1
        if ($id) {
            // [VULN: CWE-89] SQL Injection via id parameter
            $result = $conn->query("SELECT * FROM users WHERE id=$id");
            if ($result && $result->num_rows > 0) {
                $user = $result->fetch_assoc();
                // Returns password hash! Should never expose this
                echo json_encode([
                    'success' => true,
                    'data' => $user // Returns everything including password hash
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'User not found']);
            }
        } else {
            // Returns ALL users with sensitive data
            $result = $conn->query("SELECT * FROM users LIMIT 50");
            $users = [];
            while ($u = $result->fetch_assoc()) $users[] = $u;
            echo json_encode(['success' => true, 'data' => $users, 'count' => count($users)]);
        }
        break;

    case 'thread':
        // [VULN: CWE-89] SQL Injection
        $result = $conn->query("SELECT * FROM threads WHERE id=$id");
        $thread = $result ? $result->fetch_assoc() : null;
        echo json_encode(['success' => (bool)$thread, 'data' => $thread]);
        break;

    case 'search':
        $q = $_GET['q'] ?? '';
        // [VULN: CWE-89] SQL Injection in API search
        $result = $conn->query("SELECT id, username, email, role FROM users WHERE username LIKE '%$q%'");
        $users = [];
        while ($u = $result->fetch_assoc()) $users[] = $u;
        echo json_encode(['success' => true, 'data' => $users]);
        break;

    case 'stats':
        // Public stats - fine to expose
        $stats = [
            'users'   => $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'],
            'threads' => $conn->query("SELECT COUNT(*) as c FROM threads")->fetch_assoc()['c'],
            'posts'   => $conn->query("SELECT COUNT(*) as c FROM posts")->fetch_assoc()['c'],
        ];
        echo json_encode(['success' => true, 'data' => $stats]);
        break;

    case 'messages':
        // [VULN: CWE-306] No authentication - any request can read any user's messages
        // [VULN: CWE-639] IDOR
        $uid = intval($id ?? 0);
        $result = $conn->query("SELECT m.*, u.username as sender FROM messages m 
                                JOIN users u ON u.id = m.sender_id
                                WHERE m.receiver_id = $uid");
        $msgs = [];
        while ($m = $result->fetch_assoc()) $msgs[] = $m;
        echo json_encode(['success' => true, 'data' => $msgs]);
        break;

    default:
        http_response_code(400);
        // [VULN: CWE-200] Reveals available endpoints
        echo json_encode([
            'success' => false, 
            'error'   => 'Invalid action',
            'available_actions' => ['user', 'thread', 'search', 'stats', 'messages'],
            'examples' => [
                'Get user: /api/user.php?action=user&id=1',
                'Get all users: /api/user.php?action=user',
                'Search: /api/user.php?action=search&q=admin',
                'Messages: /api/user.php?action=messages&id=1'
            ]
        ]);
}
?>