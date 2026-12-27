<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// Destroy session
session_destroy();

// Redirect to login
header("Location: " . BASE_URL . "login.php?logout=1");
exit();
?>
