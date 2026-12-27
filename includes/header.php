<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

$current_user = getCurrentUser();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Fixed Header -->
<header class="topbar">
    <div class="topbar-content">
        <div class="d-flex align-items-center">
            <button class="sidebar-toggle d-lg-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="topbar-title mb-0">
                <?php
                if (isset($page_title)) {
                    echo htmlspecialchars($page_title);
                } elseif ($current_page === 'dashboard.php') {
                    echo 'Dashboard';
                } elseif (strpos($current_page, 'task') !== false) {
                    echo 'Tasks';
                } elseif (strpos($current_page, 'credential') !== false) {
                    echo 'Credentials';
                } elseif (strpos($current_page, 'document') !== false) {
                    echo 'Documents';
                } else {
                    echo 'Task Management System';
                }
                ?>
            </h1>
        </div>

        <div class="topbar-actions">
            <div class="dropdown">
                <button class="btn user-menu dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <span class="d-none d-md-inline"><?php echo htmlspecialchars($current_user['name']); ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>