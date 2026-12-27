<?php
// Utility Functions

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Get current logged-in user
function getCurrentUser() {
    global $conn;
    if (!isLoggedIn()) return null;
    
    $user_id = $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
    return $result->fetch_assoc();
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . BASE_URL . "login.php");
        exit();
    }
}

// Sanitize input
function sanitize($data) {
    global $conn;
    return $conn->real_escape_string(strip_tags(trim($data)));
}

// Hash password
function hashPassword($password) {
    return md5($password);
}

// Verify password
function verifyPassword($password, $hash) {
    return md5($password) === $hash;
}

// Format date
function formatDate($date) {
    return date('d-m-Y', strtotime($date));
}

// Format datetime
function formatDateTime($datetime) {
    return date('d-m-Y H:i', strtotime($datetime));
}

// Encrypt sensitive data
function encryptData($data, $key = 'personal_app_secret') {
    return base64_encode($data ^ $key);
}

// Decrypt sensitive data
function decryptData($data, $key = 'personal_app_secret') {
    return base64_decode($data) ^ $key;
}

// Sanitize array of values
function sanitizeArray($arr) {
    if (!is_array($arr)) return [];
    global $conn;
    $clean = [];
    foreach ($arr as $item) {
        $item = trim($item);
        if ($item === '') continue;
        $clean[] = $conn->real_escape_string(strip_tags($item));
    }
    return $clean;
}

// Validate phone number (basic)
function isValidPhone($phone) {
    // allow digits, spaces, +, -, ()
    return preg_match('/^[0-9\+\-\s\(\)]+$/', $phone);
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate URL
function isValidURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// Simple encryption for card data
function simpleEncrypt($text) {
    $key = "personal_app_2026";
    $encrypted = openssl_encrypt($text, "AES-128-ECB", $key);
    return $encrypted;
}

// Simple decryption for card data
function simpleDecrypt($text) {
    $key = "personal_app_2026";
    $decrypted = openssl_decrypt($text, "AES-128-ECB", $key);
    return $decrypted;
}

// Get total count
function countRecords($table, $condition = "") {
    global $conn;
    $sql = "SELECT COUNT(*) as count FROM $table";
    if ($condition) $sql .= " WHERE $condition";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return $row['count'];
}

// Get today's tasks
function getTodayTasks($user_id) {
    global $conn;
    $query = "SELECT * FROM tasks WHERE user_id = $user_id AND next_followup_date = CURDATE() ORDER BY next_followup_time ASC";
    return $conn->query($query);
}

// Get today's followups
function getTodayFollowups($user_id) {
    global $conn;
    $query = "SELECT t.*, tfh.followup_date, tfh.details FROM tasks t 
              LEFT JOIN task_followup_history tfh ON t.id = tfh.task_id 
              WHERE t.user_id = $user_id AND DATE(tfh.followup_date) = CURDATE()
              ORDER BY tfh.followup_date DESC";
    return $conn->query($query);
}

// Upload file
function uploadFile($file, $destination) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    $upload_dir = UPLOAD_DIR . $destination;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $target_path = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $destination . $filename;
    }
    return false;
}

// Delete file
function deleteFile($filepath) {
    $full_path = UPLOAD_DIR . $filepath;
    if (file_exists($full_path)) {
        return unlink($full_path);
    }
    return false;
}

// API Response
function apiResponse($success, $message, $data = null, $code = 200) {
    header('Content-Type: application/json');
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

// Log activity
function logActivity($user_id, $action, $details) {
    global $conn;
    $action = sanitize($action);
    $details = sanitize($details);
    $sql = "INSERT INTO activity_logs (user_id, action, details) VALUES ($user_id, '$action', '$details')";
    return $conn->query($sql);
}
?>
