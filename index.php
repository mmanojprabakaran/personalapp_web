<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// If logged in, redirect to dashboard
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit();
}

// If not logged in, redirect to login
header("Location: " . BASE_URL . "login.php");
exit();
?>
