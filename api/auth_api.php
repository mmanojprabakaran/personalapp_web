<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($action === 'login' && $method === 'POST') {
    $username = sanitize($_POST['username'] ?? $input['username'] ?? '');
    $password = $_POST['password'] ?? $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        apiResponse(false, 'Username and password are required', null, 400);
    }

    $result = $conn->query("SELECT * FROM users WHERE username = '$username'");
    if ($result === false) {
        apiResponse(false, 'Login DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (verifyPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['login_time'] = time();
            
            $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");

            // Mobile/React Native fetch often does not persist Set-Cookie across origins; return session id so the client can send Cookie: PHPSESSID=...
            apiResponse(true, 'Login successful', [
                'user_id' => $user['id'],
                'username' => $user['username'],
                'name' => $user['name'],
                'email' => $user['email'],
                'mobile' => $user['mobile'],
                'session_id' => session_id(),
            ]);
        } else {
            apiResponse(false, 'Invalid password', null, 401);
        }
    } else {
        apiResponse(false, 'Username not found', null, 401);
    }
}

elseif ($action === 'logout' && $method === 'GET') {
    session_destroy();
    apiResponse(true, 'Logout successful');
}

elseif ($action === 'check-session' && $method === 'GET') {
    if (isLoggedIn()) {
        $user = getCurrentUser();
        apiResponse(true, 'Session valid', [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'name' => $user['name']
        ]);
    } else {
        apiResponse(false, 'Session expired', null, 401);
    }
}

elseif ($action === 'change-password' && $method === 'POST') {
    if (!isLoggedIn()) {
        apiResponse(false, 'Unauthorized', null, 401);
    }

    $user = getCurrentUser();
    $user_id = $user['id'];
    $old_password = $_POST['old_password'] ?? $input['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? $input['new_password'] ?? '';

    if (empty($old_password) || empty($new_password)) {
        apiResponse(false, 'All fields are required', null, 400);
    }

    if (!verifyPassword($old_password, $user['password'])) {
        apiResponse(false, 'Current password is incorrect', null, 401);
    }

    if (strlen($new_password) < 6) {
        apiResponse(false, 'Password must be at least 6 characters', null, 400);
    }

    $hashed = hashPassword($new_password);
        if ($conn->query("UPDATE users SET password = '$hashed' WHERE id = $user_id")) {
        apiResponse(true, 'Password changed successfully');
    } else {
            apiResponse(false, 'Failed to change password: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

else {
    apiResponse(false, 'Invalid action', null, 400);
}
?>
