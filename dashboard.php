<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$user = getCurrentUser();
$user_id = $user['id'];

// Get today's tasks
$today_tasks = getTodayTasks($user_id);
$today_tasks_count = $today_tasks->num_rows;

// Get today's followups
$today_followups = getTodayFollowups($user_id);
$today_followups_count = $today_followups->num_rows;

// Get statistics
$total_tasks = countRecords('tasks', "user_id = $user_id");
$open_tasks = countRecords('tasks', "user_id = $user_id AND status = 'Open'");
$won_tasks = countRecords('tasks', "user_id = $user_id AND status = 'Won'");
$credentials = countRecords('user_credentials', "user_id = $user_id");
$documents = countRecords('documents', "user_id = $user_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Task Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Page Content -->
    <div class="page-header">
        <h1 class="page-title mb-0"><i class="fas fa-chart-line me-3"></i>Dashboard</h1>
        <p class="page-subtitle mt-1">Welcome back, <?php echo htmlspecialchars($user['name']); ?>! Here's an overview of your tasks and followups.</p>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="stats-card">
                <div class="stats-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stats-value"><?php echo $total_tasks; ?></div>
                <div class="stats-label">Total Tasks</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stats-card bg-gradient-info">
                <div class="stats-icon">
                    <i class="fas fa-hourglass-start"></i>
                </div>
                <div class="stats-value"><?php echo $open_tasks; ?></div>
                <div class="stats-label">Open Tasks</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stats-card bg-gradient-success">
                <div class="stats-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stats-value"><?php echo $won_tasks; ?></div>
                <div class="stats-label">Completed Tasks</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stats-card bg-gradient-warning">
                <div class="stats-icon">
                    <i class="fas fa-file"></i>
                </div>
                <div class="stats-value"><?php echo $documents; ?></div>
                <div class="stats-label">Documents</div>
            </div>
        </div>
    </div>

    <!-- Today's Tasks & Followup Notifications -->
    <div class="row g-4 mb-5">
        <!-- Today's Tasks -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar-day me-2"></i>Today's Tasks
                        <?php if ($today_tasks_count > 0): ?>
                            <span class="badge bg-primary ms-2"><?php echo $today_tasks_count; ?></span>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($today_tasks_count > 0): ?>
                        <div class="row g-3">
                            <?php while ($task = $today_tasks->fetch_assoc()): ?>
                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3 dashboard-item h-100 <?php
                                        echo $task['status'] === 'Open'
                                            ? 'dashboard-item-open'
                                            : ($task['status'] === 'Won'
                                                ? 'dashboard-item-won'
                                                : ($task['status'] === 'WIP'
                                                    ? 'dashboard-item-wip'
                                                    : 'dashboard-item-drop'));
                                    ?>">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 fw-bold">
                                                <a href="<?php echo BASE_URL; ?>pages/task.php?action=view&id=<?php echo $task['id']; ?>"
                                                   class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars(substr($task['name'], 0, 40)); ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i><?php echo $task['next_followup_time']; ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php
                                            echo $task['status'] === 'Open' ? 'danger' :
                                            ($task['status'] === 'Won' ? 'success' : 'warning'); ?> rounded-pill px-3 py-2">
                                            <?php echo $task['status']; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                            <h5>All caught up!</h5>
                            <p>No tasks scheduled for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Today Followup Notifications -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bell me-2"></i>Today Followup Notifications
                        <?php if ($today_followups_count > 0): ?>
                            <span class="badge bg-success ms-2"><?php echo $today_followups_count; ?></span>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($today_followups_count > 0): ?>
                        <div class="notifications-list">
                            <?php while ($followup = $today_followups->fetch_assoc()): ?>
                                <div class="notification-item dashboard-notif <?php
                                    echo $followup['status'] === 'Open'
                                        ? 'dashboard-notif-open'
                                        : ($followup['status'] === 'Won'
                                            ? 'dashboard-notif-won'
                                            : ($followup['status'] === 'WIP'
                                                ? 'dashboard-notif-wip'
                                                : 'dashboard-notif-drop'));
                                ?>">
                                    <div class="notification-main">
                                        <div class="notification-title">
                                            <a href="<?php echo BASE_URL; ?>pages/task.php?action=view&id=<?php echo $followup['id']; ?>"
                                               class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars(substr($followup['name'], 0, 55)); ?>
                                            </a>
                                        </div>

                                        <div class="notification-details">
                                            <?php
                                                $detailsText = trim($followup['details'] ?? '');
                                                echo $detailsText !== '' ? htmlspecialchars($detailsText) : '<span class="text-muted">No remarks</span>';
                                            ?>
                                        </div>

                                        <div class="mt-2 d-flex gap-2 flex-wrap">
                                            <span class="badge bg-<?php
                                                echo $followup['status'] === 'Open' ? 'danger' :
                                                    ($followup['status'] === 'Won' ? 'success' :
                                                    ($followup['status'] === 'WIP' ? 'warning' : 'secondary')); ?> rounded-pill">
                                                <?php echo htmlspecialchars($followup['status']); ?>
                                            </span>
                                            <span class="badge bg-<?php
                                                echo $followup['type'] === 'Hot' ? 'danger' :
                                                    ($followup['type'] === 'Cold' ? 'info' : 'warning'); ?> rounded-pill <?php
                                                echo $followup['type'] === 'Hot'
                                                    ? 'dashboard-notif-badge-hot'
                                                    : ($followup['type'] === 'Cold' ? 'dashboard-notif-badge-cold' : 'dashboard-notif-badge-warm');
                                            ?>">
                                                <?php echo htmlspecialchars($followup['type']); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="notification-time">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('H:i', strtotime($followup['followup_date'])); ?>
                                        <small>Followup</small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-calendar-check text-info"></i>
                            </div>
                            <h5>No followups today</h5>
                            <p>All followups are up to date</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0"><i class="fas fa-rocket me-2"></i>Quick Actions</h5>
        </div>
        <div class="card-body">
            <div class="d-flex gap-3 flex-wrap">
                <a href="pages/task.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>New Task
                </a>
                <a href="pages/credential.php?action=create" class="btn btn-success">
                    <i class="fas fa-lock me-2"></i>Add Credential
                </a>
                <a href="pages/document.php?action=create" class="btn btn-info">
                    <i class="fas fa-file-upload me-2"></i>Upload Document
                </a>
                <a href="pages/change-password.php" class="btn btn-warning">
                    <i class="fas fa-key me-2"></i>Change Password
                </a>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
</body>
</html>
