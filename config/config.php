<?php
// Database Configuration
define('DB_SERVER', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'personal_app');

// Create connection
$conn = new mysqli(DB_SERVER, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Avoid blank 500 responses: return JSON for API routes.
    $isApiRequest = isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/api/') !== false;
    if ($isApiRequest) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'DB connection failed: ' . ($conn->connect_error ?? 'unknown'),
        ]);
        exit();
    }
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Session configuration
session_start();
define('SESSION_TIMEOUT', 1800); // 30 minutes

// Base URL
define('BASE_URL', 'http://localhost/personal_app/');

// Upload directory
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
?>
