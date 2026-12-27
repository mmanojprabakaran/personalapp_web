<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Fixed Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <i class="fas fa-tasks"></i>
            <span>Task Manager</span>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>dashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (strpos($current_page, 'task') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/task.php">
                    <i class="fas fa-tasks"></i>
                    <span>Tasks</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (strpos($current_page, 'credential') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/credential.php">
                    <i class="fas fa-key"></i>
                    <span>Credentials</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo (strpos($current_page, 'document') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/document.php">
                    <i class="fas fa-file"></i>
                    <span>Documents</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars(getCurrentUser()['name']); ?></div>
                <div class="user-role">User</div>
            </div>
        </div>
    </div>
</aside>