<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    apiResponse(false, 'Unauthorized', null, 401);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];

if ($action === 'stats' && $method === 'GET') {
    $stats = [
        'total_tasks' => countRecords('tasks', "user_id = $user_id"),
        'open_tasks' => countRecords('tasks', "user_id = $user_id AND status = 'Open'"),
        'wip_tasks' => countRecords('tasks', "user_id = $user_id AND status = 'WIP'"),
        'won_tasks' => countRecords('tasks', "user_id = $user_id AND status = 'Won'"),
        'drop_tasks' => countRecords('tasks', "user_id = $user_id AND status = 'Drop'"),
        'total_credentials' => countRecords('user_credentials', "user_id = $user_id"),
        'total_documents' => countRecords('documents', "user_id = $user_id")
    ];
    apiResponse(true, 'Dashboard stats', $stats);
}

elseif ($action === 'today-tasks' && $method === 'GET') {
    $result = $conn->query("SELECT * FROM tasks WHERE user_id = $user_id AND next_followup_date = CURDATE() ORDER BY next_followup_time ASC");
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    apiResponse(true, 'Today tasks', $tasks);
}

elseif ($action === 'today-followups' && $method === 'GET') {
    $result = $conn->query("SELECT t.*, tfh.followup_date, tfh.details FROM tasks t 
                           LEFT JOIN task_followup_history tfh ON t.id = tfh.task_id 
                           WHERE t.user_id = $user_id AND DATE(tfh.followup_date) = CURDATE()
                           ORDER BY tfh.followup_date DESC");
    $followups = [];
    while ($row = $result->fetch_assoc()) {
        $followups[] = $row;
    }
    apiResponse(true, 'Today followups', $followups);
}

elseif ($action === 'pending-followups' && $method === 'GET') {
    $result = $conn->query("SELECT t.*, COUNT(tfh.id) as pending_count FROM tasks t 
                           LEFT JOIN task_followup_history tfh ON t.id = tfh.task_id AND tfh.followup_date > NOW()
                           WHERE t.user_id = $user_id
                           GROUP BY t.id
                           HAVING pending_count > 0
                           ORDER BY t.next_followup_date ASC
                           LIMIT 10");
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    apiResponse(true, 'Pending followups', $tasks);
}

else {
    apiResponse(false, 'Invalid action', null, 400);
}
?>
