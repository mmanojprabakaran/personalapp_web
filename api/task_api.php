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
$input = json_decode(file_get_contents('php://input'), true);

if ($action === 'list' && $method === 'GET') {
    $status = $_GET['status'] ?? '';
    $sql = "SELECT * FROM tasks WHERE user_id = $user_id";
    if ($status) {
        $status = sanitize($status);
        $sql .= " AND status = '$status'";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $result = $conn->query($sql);
    if ($result === false) {
        apiResponse(false, 'Tasks list DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }

    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    
    apiResponse(true, 'Tasks retrieved', $tasks);
}

elseif ($action === 'get' && $method === 'GET') {
    $task_id = intval($_GET['id'] ?? 0);
    if (!$task_id) {
        apiResponse(false, 'Task ID required', null, 400);
    }

    $result = $conn->query("SELECT * FROM tasks WHERE id = $task_id AND user_id = $user_id");
    if ($result === false) {
        apiResponse(false, 'Task get DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
    if ($result->num_rows === 0) {
        apiResponse(false, 'Task not found', null, 404);
    }

    $task = $result->fetch_assoc();
    
    // Get related data
    $phones = [];
    $phone_result = $conn->query("SELECT phone_number FROM task_phone_numbers WHERE task_id = $task_id");
    if ($phone_result) {
        while ($p = $phone_result->fetch_assoc()) $phones[] = $p['phone_number'];
    }
    
    $emails = [];
    $email_result = $conn->query("SELECT email_id FROM task_email_ids WHERE task_id = $task_id");
    if ($email_result) {
        while ($e = $email_result->fetch_assoc()) $emails[] = $e['email_id'];
    }
    
    $task['phones'] = $phones;
    $task['emails'] = $emails;

    // Get attachments
    $attachments = [];
    $att_result = $conn->query("SELECT id, name, file_path, remarks FROM task_attachments WHERE task_id = $task_id ORDER BY id DESC");
    if ($att_result) {
        while ($a = $att_result->fetch_assoc()) {
            $attachments[] = [
                'id' => $a['id'],
                'name' => $a['name'],
                'file_url' => BASE_URL . 'uploads/' . ltrim($a['file_path'], '/'),
                'remarks' => $a['remarks']
            ];
        }
    }

    $task['attachments'] = $attachments;

    // Get followup history
    $followups = [];
    $f_result = $conn->query("SELECT id, followup_date, details FROM task_followup_history WHERE task_id = $task_id ORDER BY followup_date DESC");
    if ($f_result) {
        while ($f = $f_result->fetch_assoc()) {
            $followups[] = $f;
        }
    }

    $task['followups'] = $followups;

    apiResponse(true, 'Task retrieved', $task);
}

elseif ($action === 'create' && $method === 'POST') {
    $name = sanitize($_POST['name'] ?? $input['name'] ?? '');
    $company_name = sanitize($_POST['company_name'] ?? $input['company_name'] ?? '');
    $status = sanitize($_POST['status'] ?? $input['status'] ?? 'Open');
    $type = sanitize($_POST['type'] ?? $input['type'] ?? 'Warm');
    $requirements = sanitize($_POST['requirements'] ?? $input['requirements'] ?? '');
    $location = sanitize($_POST['location'] ?? $input['location'] ?? '');
    $next_followup_date = sanitize($_POST['next_followup_date'] ?? $input['next_followup_date'] ?? '');
    $next_followup_time = sanitize($_POST['next_followup_time'] ?? $input['next_followup_time'] ?? '');

    if (empty($name)) {
        apiResponse(false, 'Task name is required', null, 400);
    }

    $sql = "INSERT INTO tasks (user_id, name, company_name, status, type, requirements, location, next_followup_date, next_followup_time) 
            VALUES ($user_id, '$name', '$company_name', '$status', '$type', '$requirements', '$location', '$next_followup_date', '$next_followup_time')";
    
    if ($conn->query($sql)) {
        $task_id = $conn->insert_id;

        // Add phones (mobile web uses phone_numbers[])
        $phone_numbers = $_POST['phone_numbers'] ?? $input['phone_numbers'] ?? $_POST['phones'] ?? $input['phones'] ?? [];
        if (is_string($phone_numbers)) $phone_numbers = explode(',', $phone_numbers);
        if (!is_array($phone_numbers)) $phone_numbers = [];
        foreach ($phone_numbers as $phone) {
            $phone = sanitize(trim($phone));
            if ($phone) $conn->query("INSERT INTO task_phone_numbers (task_id, phone_number) VALUES ($task_id, '$phone')");
        }

        // Add emails (mobile web uses emails[])
        $emails = $_POST['emails'] ?? $input['emails'] ?? [];
        if (is_string($emails)) $emails = explode(',', $emails);
        if (!is_array($emails)) $emails = [];
        foreach ($emails as $email) {
            $email = sanitize(trim($email));
            if ($email) $conn->query("INSERT INTO task_email_ids (task_id, email_id) VALUES ($task_id, '$email')");
        }

        // Save attachments (multiple)
        if (isset($_FILES['attachments']) && isset($_FILES['attachments']['name'])) {
            $attachment_names = $_POST['attachment_names'] ?? [];
            $attachment_remarks = $_POST['attachment_remarks'] ?? [];

            $files = $_FILES['attachments'];
            $names = $files['name'];
            $tmpNames = $files['tmp_name'] ?? null;
            $errors = $files['error'] ?? null;

            // Normalize PHP's $_FILES shape (single file can be non-array).
            $namesArr = is_array($names) ? $names : [$names];
            $tmpArr = is_array($tmpNames) ? $tmpNames : [$tmpNames];
            $errArr = is_array($errors) ? $errors : [$errors];

            $count = count($namesArr);
            for ($idx = 0; $idx < $count; $idx++) {
                $fileName = $namesArr[$idx] ?? '';
                if (empty($fileName)) continue;
                $fileErr = $errArr[$idx] ?? UPLOAD_ERR_NO_FILE;
                if ($fileErr !== UPLOAD_ERR_OK) continue;

                $tmpName = $tmpArr[$idx] ?? null;
                if (empty($tmpName)) continue;

                $file = [
                    'name' => $fileName,
                    'tmp_name' => $tmpName,
                    'error' => $fileErr,
                ];

                $uploadedPath = uploadFile($file, 'tasks/');
                if ($uploadedPath) {
                    $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                    $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';
                    if (empty($rowName)) $rowName = sanitize($fileName);

                    $conn->query(
                        "INSERT INTO task_attachments (task_id, name, file_path, remarks)
                         VALUES ($task_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                    );
                }
            }
        }

        apiResponse(true, 'Task created successfully', ['task_id' => $task_id], 201);
    } else {
        apiResponse(false, 'Failed to create task: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

elseif ($action === 'update' && ($method === 'PUT' || $method === 'POST')) {
    $task_id = intval($_POST['task_id'] ?? $input['task_id'] ?? 0);
    if (!$task_id) {
        apiResponse(false, 'Task ID required', null, 400);
    }

    // Verify ownership
    $verify = $conn->query("SELECT id FROM tasks WHERE id = $task_id AND user_id = $user_id");
    if ($verify->num_rows === 0) {
        apiResponse(false, 'Task not found', null, 404);
    }

    $name = sanitize($_POST['name'] ?? $input['name'] ?? '');
    $company_name = sanitize($_POST['company_name'] ?? $input['company_name'] ?? '');
    $status = sanitize($_POST['status'] ?? $input['status'] ?? '');
    $type = sanitize($_POST['type'] ?? $input['type'] ?? '');
    $requirements = sanitize($_POST['requirements'] ?? $input['requirements'] ?? '');
    $location = sanitize($_POST['location'] ?? $input['location'] ?? '');
    $next_followup_date = sanitize($_POST['next_followup_date'] ?? $input['next_followup_date'] ?? '');
    $next_followup_time = sanitize($_POST['next_followup_time'] ?? $input['next_followup_time'] ?? '');

    $updates = [];
    if ($name) $updates[] = "name = '$name'";
    if ($company_name) $updates[] = "company_name = '$company_name'";
    if ($status) $updates[] = "status = '$status'";
    if ($type) $updates[] = "type = '$type'";
    if ($requirements) $updates[] = "requirements = '$requirements'";
    if ($location) $updates[] = "location = '$location'";
    if ($next_followup_date) $updates[] = "next_followup_date = '$next_followup_date'";
    if ($next_followup_time) $updates[] = "next_followup_time = '$next_followup_time'";

    if (empty($updates)) {
        apiResponse(false, 'No valid fields to update', null, 400);
    }

    $sql = "UPDATE tasks SET " . implode(', ', $updates) . " WHERE id = $task_id";
    if ($conn->query($sql)) {
        // Update phone numbers (like web)
        $conn->query("DELETE FROM task_phone_numbers WHERE task_id = $task_id");
        $phone_numbers = $_POST['phone_numbers'] ?? $input['phone_numbers'] ?? $_POST['phones'] ?? $input['phones'] ?? [];
        if (is_string($phone_numbers)) $phone_numbers = explode(',', $phone_numbers);
        if (!is_array($phone_numbers)) $phone_numbers = [];
        foreach ($phone_numbers as $phone) {
            $phone = sanitize(trim($phone));
            if ($phone) $conn->query("INSERT INTO task_phone_numbers (task_id, phone_number) VALUES ($task_id, '$phone')");
        }

        // Update emails (like web)
        $conn->query("DELETE FROM task_email_ids WHERE task_id = $task_id");
        $emails = $_POST['emails'] ?? $input['emails'] ?? [];
        if (is_string($emails)) $emails = explode(',', $emails);
        if (!is_array($emails)) $emails = [];
        foreach ($emails as $email) {
            $email = sanitize(trim($email));
            if ($email) $conn->query("INSERT INTO task_email_ids (task_id, email_id) VALUES ($task_id, '$email')");
        }

        // Add new attachments (does not delete existing)
        if (isset($_FILES['attachments']) && isset($_FILES['attachments']['name'])) {
            $attachment_names = $_POST['attachment_names'] ?? [];
            $attachment_remarks = $_POST['attachment_remarks'] ?? [];

            $files = $_FILES['attachments'];
            $names = $files['name'];
            $tmpNames = $files['tmp_name'] ?? null;
            $errors = $files['error'] ?? null;

            // Normalize PHP's $_FILES shape (single file can be non-array).
            $namesArr = is_array($names) ? $names : [$names];
            $tmpArr = is_array($tmpNames) ? $tmpNames : [$tmpNames];
            $errArr = is_array($errors) ? $errors : [$errors];

            $count = count($namesArr);
            for ($idx = 0; $idx < $count; $idx++) {
                $fileName = $namesArr[$idx] ?? '';
                if (empty($fileName)) continue;
                $fileErr = $errArr[$idx] ?? UPLOAD_ERR_NO_FILE;
                if ($fileErr !== UPLOAD_ERR_OK) continue;

                $tmpName = $tmpArr[$idx] ?? null;
                if (empty($tmpName)) continue;

                $file = [
                    'name' => $fileName,
                    'tmp_name' => $tmpName,
                    'error' => $fileErr,
                ];

                $uploadedPath = uploadFile($file, 'tasks/');
                if ($uploadedPath) {
                    $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                    $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';
                    if (empty($rowName)) $rowName = sanitize($fileName);

                    $conn->query(
                        "INSERT INTO task_attachments (task_id, name, file_path, remarks)
                         VALUES ($task_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                    );
                }
            }
        }

        apiResponse(true, 'Task updated successfully');
    } else {
        apiResponse(false, 'Failed to update task: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

elseif ($action === 'delete-attachment' && $method === 'POST') {
    $attachment_id = intval($_POST['attachment_id'] ?? $input['attachment_id'] ?? 0);
    if (!$attachment_id) {
        apiResponse(false, 'Attachment ID required', null, 400);
    }

    $verify = $conn->query(
        "SELECT ta.id, ta.file_path
         FROM task_attachments ta
         INNER JOIN tasks t ON t.id = ta.task_id
         WHERE ta.id = $attachment_id AND t.user_id = $user_id
         LIMIT 1"
    );

    if ($verify->num_rows === 0) {
        apiResponse(false, 'Attachment not found', null, 404);
    }

    $att = $verify->fetch_assoc();
    deleteFile($att['file_path']);
    $conn->query("DELETE FROM task_attachments WHERE id = $attachment_id");
    apiResponse(true, 'Attachment deleted successfully');
}

elseif ($action === 'delete' && ($method === 'DELETE' || $method === 'POST')) {
    $task_id = intval($_POST['task_id'] ?? $_POST['id'] ?? $_GET['id'] ?? $input['task_id'] ?? $input['id'] ?? 0);
    if (!$task_id) {
        apiResponse(false, 'Task ID required', null, 400);
    }

    if ($conn->query("DELETE FROM tasks WHERE id = $task_id AND user_id = $user_id")) {
        apiResponse(true, 'Task deleted successfully');
    } else {
        apiResponse(false, 'Failed to delete task', null, 500);
    }
}

elseif ($action === 'add-followup' && $method === 'POST') {
    $task_id = intval($_POST['task_id'] ?? $input['task_id'] ?? 0);
    $followup_date = sanitize($_POST['followup_date'] ?? $input['followup_date'] ?? '');
    $details = sanitize($_POST['details'] ?? $input['details'] ?? '');

    if (!$task_id || !$followup_date) {
        apiResponse(false, 'Task ID and date are required', null, 400);
    }

    // Verify ownership
    $verify = $conn->query("SELECT id FROM tasks WHERE id = $task_id AND user_id = $user_id");
    if ($verify->num_rows === 0) {
        apiResponse(false, 'Task not found', null, 404);
    }

    if ($conn->query("INSERT INTO task_followup_history (task_id, followup_date, details) VALUES ($task_id, '$followup_date', '$details')")) {
        $followup_id = $conn->insert_id;

        // Optional attachment for followup
        if (isset($_FILES['followup_attachment']) && isset($_FILES['followup_attachment']['error']) && $_FILES['followup_attachment']['error'] === UPLOAD_ERR_OK) {
            $file = [
                'name' => $_FILES['followup_attachment']['name'],
                'tmp_name' => $_FILES['followup_attachment']['tmp_name'],
                'error' => $_FILES['followup_attachment']['error'],
            ];

            $uploadedPath = uploadFile($file, 'tasks/followups/');
            if ($uploadedPath) {
                $conn->query(
                    "UPDATE task_followup_history
                     SET details = CONCAT(details, ' [Attachment: ', '$uploadedPath', ']')
                     WHERE id = $followup_id"
                );
            }
        }

        $conn->query("UPDATE tasks SET followup_count = followup_count + 1 WHERE id = $task_id");
        apiResponse(true, 'Followup added successfully', null, 201);
    } else {
        apiResponse(false, 'Failed to add followup: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

else {
    apiResponse(false, 'Invalid action', null, 400);
}
?>
