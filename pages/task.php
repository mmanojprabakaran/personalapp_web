<?php
$page_title = 'Tasks';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$user = getCurrentUser();
$user_id = $user['id'];
$action = $_GET['action'] ?? 'list';
$task_id = $_GET['id'] ?? null;
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $postAction = $_POST['action'];

    if ($postAction === 'create' || $postAction === 'update') {
        $name = sanitize($_POST['name'] ?? '');
        $company_name = sanitize($_POST['company_name'] ?? '');
        $status = sanitize($_POST['status'] ?? 'Open');
        $type = sanitize($_POST['type'] ?? 'Warm');
        $requirements = sanitize($_POST['requirements'] ?? '');
        $location = sanitize($_POST['location'] ?? '');
        $next_followup_date = sanitize($_POST['next_followup_date'] ?? '');
        $next_followup_time = sanitize($_POST['next_followup_time'] ?? '');

        // Dynamic fields
        $phone_numbers = $_POST['phone_numbers'] ?? [];
        if (!is_array($phone_numbers)) {
            $phone_numbers = array_filter(array_map('trim', explode(',', $phone_numbers)));
        }

        $email_ids = $_POST['emails'] ?? [];
        if (!is_array($email_ids)) {
            $email_ids = array_filter(array_map('trim', explode(',', $email_ids)));
        }

        $valid_phones = [];
        foreach ($phone_numbers as $phone) {
            $phone = sanitize($phone);
            if ($phone === '') {
                continue;
            }
            if (!isValidPhone($phone)) {
                $error = 'Please enter a valid mobile number format.';
                break;
            }
            $valid_phones[] = $phone;
        }

        $valid_emails = [];
        if (!$error) {
            foreach ($email_ids as $email) {
                $email = sanitize($email);
                if ($email === '') {
                    continue;
                }
                if (!isValidEmail($email)) {
                    $error = 'Please enter a valid email address.';
                    break;
                }
                $valid_emails[] = $email;
            }
        }

        if (empty($name) && !$error) {
            $error = 'Task name is required.';
        }

        if (!$error) {
            if ($postAction === 'create') {
                $sql = "INSERT INTO tasks (user_id, name, company_name, status, type, requirements, location, next_followup_date, next_followup_time) VALUES ($user_id, '$name', '$company_name', '$status', '$type', '$requirements', '$location', '$next_followup_date', '$next_followup_time')";

                if ($conn->query($sql)) {
                    $task_id = $conn->insert_id;
                    $message = 'Task created successfully!';
                    $action = 'list';
                } else {
                    $error = 'Failed to create task.';
                }
            } else {
                $task_id = intval($_POST['task_id']);
                $sql = "UPDATE tasks SET name='$name', company_name='$company_name', status='$status', type='$type', requirements='$requirements', location='$location', next_followup_date='$next_followup_date', next_followup_time='$next_followup_time' WHERE id=$task_id AND user_id=$user_id";

                if ($conn->query($sql)) {
                    $message = 'Task updated successfully!';
                } else {
                    $error = 'Failed to update task.';
                }
            }

            if (empty($error) && isset($task_id)) {
                // Update phone numbers
                $conn->query("DELETE FROM task_phone_numbers WHERE task_id = $task_id");
                foreach ($valid_phones as $phone) {
                    $conn->query("INSERT INTO task_phone_numbers (task_id, phone_number) VALUES ($task_id, '$phone')");
                }

                // Update email IDs
                $conn->query("DELETE FROM task_email_ids WHERE task_id = $task_id");
                foreach ($valid_emails as $email) {
                    $conn->query("INSERT INTO task_email_ids (task_id, email_id) VALUES ($task_id, '$email')");
                }

                // Save attachments (multiple)
                $attachment_names = $_POST['attachment_names'] ?? [];
                $attachment_remarks = $_POST['attachment_remarks'] ?? [];

                if (isset($_FILES['attachments']) && isset($_FILES['attachments']['name'])) {
                    foreach ($_FILES['attachments']['name'] as $idx => $fileName) {
                        if (empty($fileName)) continue;
                        if ($_FILES['attachments']['error'][$idx] !== UPLOAD_ERR_OK) continue;

                        $file = [
                            'name' => $fileName,
                            'tmp_name' => $_FILES['attachments']['tmp_name'][$idx],
                            'error' => $_FILES['attachments']['error'][$idx],
                        ];

                        $uploadedPath = uploadFile($file, 'tasks/');
                        if ($uploadedPath) {
                            $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                            $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';

                            // Fallback to original file name if Name column left empty
                            if (empty($rowName)) {
                                $rowName = sanitize($fileName);
                            }

                            $conn->query(
                                "INSERT INTO task_attachments (task_id, name, file_path, remarks)
                                 VALUES ($task_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                            );
                        }
                    }
                }
            }
        }

    } elseif ($postAction === 'delete') {
        $task_id = intval($_POST['task_id']);
        if ($conn->query("DELETE FROM tasks WHERE id=$task_id AND user_id=$user_id")) {
            $message = 'Task deleted successfully!';
            $action = 'list';
        } else {
            $error = 'Failed to delete task.';
        }

    } elseif ($postAction === 'add_attachment') {
        $task_id = intval($_POST['task_id']);
        $att_name = sanitize($_POST['attachment_name'] ?? '');
        $att_remarks = sanitize($_POST['attachment_remarks'] ?? '');
        
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $file = [
                'name' => $_FILES['attachment']['name'],
                'tmp_name' => $_FILES['attachment']['tmp_name'],
                'error' => $_FILES['attachment']['error'],
            ];
            $uploadedPath = uploadFile($file, 'tasks/');
            if ($uploadedPath) {
                $conn->query("INSERT INTO task_attachments (task_id, name, file_path, remarks) VALUES ($task_id, '$att_name', '$uploadedPath', '$att_remarks')");
                $message = 'Attachment added successfully!';
            } else {
                $error = 'Failed to upload attachment.';
            }
        }

    } elseif ($postAction === 'delete_attachment') {
        $attachment_id = intval($_POST['attachment_id']);
        $task_id = intval($_POST['task_id']);
        $attRes = $conn->query("SELECT * FROM task_attachments WHERE id=$attachment_id AND task_id=$task_id LIMIT 1");
        if ($attRes && $attRes->num_rows > 0) {
            $att = $attRes->fetch_assoc();
            deleteFile($att['file_path']);
            $conn->query("DELETE FROM task_attachments WHERE id=$attachment_id");
            $message = 'Attachment removed successfully.';
        } else {
            $error = 'Attachment not found.';
        }

    } elseif ($postAction === 'add_followup') {
        $task_id = intval($_POST['task_id']);
        $followup_date = sanitize($_POST['followup_date']);
        $details = sanitize($_POST['followup_details']);

        if ($conn->query("INSERT INTO task_followup_history (task_id, followup_date, details) VALUES ($task_id, '$followup_date', '$details')")) {
            $followup_id = $conn->insert_id;
            $conn->query("UPDATE tasks SET followup_count = followup_count + 1 WHERE id = $task_id");

            if (isset($_FILES['followup_attachment']) && $_FILES['followup_attachment']['error'] === UPLOAD_ERR_OK) {
                $file = [
                    'name' => $_FILES['followup_attachment']['name'],
                    'tmp_name' => $_FILES['followup_attachment']['tmp_name'],
                    'error' => $_FILES['followup_attachment']['error'],
                ];
                $uploadedPath = uploadFile($file, 'tasks/followups/');
                if ($uploadedPath) {
                    $conn->query("UPDATE task_followup_history SET details = CONCAT(details, ' [Attachment: ', '$uploadedPath', ']') WHERE id = $followup_id");
                }
            }

            $message = 'Followup added successfully!';
        } else {
            $error = 'Failed to add followup.';
        }
    }
}

// Load related data for edit/view
$task = null;
$taskPhones = [];
$taskEmails = [];
$taskAttachments = [];
$taskFollowups = [];

if (($action === 'edit' || $action === 'view') && $task_id) {
    $task_id = intval($task_id);

    $task_result = $conn->query("SELECT * FROM tasks WHERE id=$task_id AND user_id=$user_id");
    if ($task_result && $task_result->num_rows > 0) {
        $task = $task_result->fetch_assoc();

        $res = $conn->query("SELECT phone_number FROM task_phone_numbers WHERE task_id = $task_id");
        while ($row = $res->fetch_assoc()) {
            $taskPhones[] = $row['phone_number'];
        }

        $res = $conn->query("SELECT email_id FROM task_email_ids WHERE task_id = $task_id");
        while ($row = $res->fetch_assoc()) {
            $taskEmails[] = $row['email_id'];
        }

        $res = $conn->query("SELECT * FROM task_attachments WHERE task_id = $task_id ORDER BY id DESC");
        while ($row = $res->fetch_assoc()) {
            $taskAttachments[] = $row;
        }

        $res = $conn->query("SELECT * FROM task_followup_history WHERE task_id = $task_id ORDER BY followup_date DESC");
        while ($row = $res->fetch_assoc()) {
            $taskFollowups[] = $row;
        }
    }
}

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
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <h1 class="page-title">Tasks Management</h1>
            <p class="page-subtitle">Create, manage, and track your tasks effectively.</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0">All Tasks</h4>
                <a href="?action=create" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>New Task
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <table id="taskTable" class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Task Name</th>
                                <th>Company</th>
                                <th>Status</th>
                                <th>Type</th>
                                <th>Next Followup</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("SELECT * FROM tasks WHERE user_id = $user_id ORDER BY created_at DESC");
                            if ($result->num_rows > 0):
                                while ($tsk = $result->fetch_assoc()):
                            ?>
                            <tr>
                                <td class="fw-600"><?php echo htmlspecialchars(substr($tsk['name'], 0, 40)); ?></td>
                                <td><?php echo htmlspecialchars($tsk['company_name'] ?: '-'); ?></td>
                                <td>
                                    <span class="badge bg-<?php
                                        echo $tsk['status'] === 'Open' ? 'danger' :
                                        ($tsk['status'] === 'Won' ? 'success' : 
                                        ($tsk['status'] === 'WIP' ? 'warning' : 'secondary')); ?> rounded-pill">
                                        <?php echo $tsk['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php
                                        echo $tsk['type'] === 'Hot' ? 'danger' :
                                        ($tsk['type'] === 'Cold' ? 'info' : 'warning'); ?> rounded-pill">
                                        <?php echo $tsk['type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($tsk['next_followup_date']): ?>
                                        <small><?php echo formatDate($tsk['next_followup_date']); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="gap-2" style="display: flex; gap: 0.5rem;">
                                        <a href="?action=view&id=<?php echo $tsk['id']; ?>" class="btn btn-outline-info btn-sm" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?action=edit&id=<?php echo $tsk['id']; ?>" class="btn btn-outline-warning btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this task?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="task_id" value="<?php echo $tsk['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="empty-state">
                                        <div class="empty-state-icon">
                                            <i class="fas fa-inbox"></i>
                                        </div>
                                        <h5 class="mt-3">No Tasks Found</h5>
                                        <p class="text-muted">Start by creating your first task to get organized.</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($action === 'view' && $task_id):
            $task_id = intval($task_id);
            $task_result = $conn->query("SELECT * FROM tasks WHERE id=$task_id AND user_id=$user_id");
            if ($task_result->num_rows === 0):
                echo '<div class="alert alert-danger">Task not found.</div>';
                $action = 'list';
            else:
                $task = $task_result->fetch_assoc();
        ?>

            <div class="row g-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0"><i class="fas fa-eye me-2"></i><?php echo htmlspecialchars($task['name']); ?></h5>
                                <small class="text-muted">Updated: <?php echo formatDateTime($task['updated_at']); ?></small>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="?action=edit&id=<?php echo $task['id']; ?>" class="btn btn-outline-warning btn-sm">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                                <a href="task.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i>Back
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <h6 class="view-field-label">Status</h6>
                                    <span class="badge bg-<?php echo $task['status'] === 'Open' ? 'danger' : ($task['status'] === 'Won' ? 'success' : 'warning'); ?> rounded-pill">
                                        <?php echo $task['status']; ?>
                                    </span>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="view-field-label">Type</h6>
                                    <span class="badge bg-<?php echo $task['type'] === 'Hot' ? 'danger' : ($task['type'] === 'Cold' ? 'info' : 'warning'); ?> rounded-pill">
                                        <?php echo $task['type']; ?> Lead
                                    </span>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="view-field-label">Next Followup</h6>
                                    <?php if ($task['next_followup_date']): ?>
                                        <p class="mb-0"><?php echo formatDate($task['next_followup_date']); ?>
                                            <?php if ($task['next_followup_time']): ?>
                                                <br><small class="text-muted"><?php echo $task['next_followup_time']; ?></small>
                                            <?php endif; ?>
                                        </p>
                                    <?php else: ?>
                                        <p class="mb-0 text-muted">Not scheduled</p>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="view-field-label">Company</h6>
                                    <p class="mb-0"><?php echo htmlspecialchars($task['company_name'] ?: '-'); ?></p>
                                </div>

                                <div class="col-12">
                                    <h6 class="view-field-label">Requirements</h6>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($task['requirements'])); ?></p>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="view-field-label">Contact Numbers</h6>
                                    <?php if (!empty($taskPhones)): ?>
                                        <ul class="list-unstyled mb-0">
                                            <?php foreach ($taskPhones as $phone): ?>
                                                <li><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($phone); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">No phone numbers added.</p>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="view-field-label">Email Addresses</h6>
                                    <?php if (!empty($taskEmails)): ?>
                                        <ul class="list-unstyled mb-0">
                                            <?php foreach ($taskEmails as $email): ?>
                                                <li><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($email); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">No email addresses added.</p>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <h6 class="view-field-label">Attachments</h6>
                                    <?php if (!empty($taskAttachments)): ?>
                                        <table id="taskAttachmentsTable" class="table table-hover mb-0">
                                            <thead>
                                                <tr>
                                                    <th style="width:80px;">S.No</th>
                                                    <th>Attachment</th>
                                                    <th>Remarks</th>
                                                    <th>File</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $attSno = 1; foreach ($taskAttachments as $att): ?>
                                                    <tr>
                                                        <td><?php echo $attSno++; ?></td>
                                                        <td>
                                                            <i class="fas fa-paperclip me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($att['name']); ?>
                                                        </td>
                                                        <td><?php echo $att['remarks'] ? htmlspecialchars($att['remarks']) : '-'; ?></td>
                                                        <td>
                                                            <a href="<?php echo BASE_URL . 'uploads/' . ltrim($att['file_path'], '/'); ?>"
                                                               target="_blank" class="btn btn-sm btn-outline-info">
                                                                <i class="fas fa-eye me-1"></i>Open
                                                            </a>
                                                        </td>
                                                        <td class="text-end">
                                                            <form method="POST" class="m-0" onsubmit="return confirm('Remove attachment?');" style="display:inline;">
                                                                <input type="hidden" name="action" value="delete_attachment">
                                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                                <input type="hidden" name="attachment_id" value="<?php echo $att['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">No attachments uploaded.</p>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <div class="card bg-light border-0">
                                        <div class="card-body">
                                            <h6 class="mb-3">Followup History</h6>
                                            <?php if (!empty($taskFollowups)): ?>
                                                <table id="taskFollowupsTable" class="table table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th style="white-space: nowrap;">Followup Date</th>
                                                            <th>Details</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($taskFollowups as $follow): ?>
                                                            <tr>
                                                                <td style="white-space: nowrap;"><strong><?php echo formatDateTime($follow['followup_date']); ?></strong></td>
                                                                <td><?php echo nl2br(htmlspecialchars($follow['details'])); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            <?php else: ?>
                                                <p class="text-muted mb-0">No followups logged yet.</p>
                                            <?php endif; ?>

                                            <hr class="my-4">
                                            <form method="POST" class="needs-validation" novalidate enctype="multipart/form-data">
                                                <input type="hidden" name="action" value="add_followup">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label for="followup_date" class="form-label">Followup Date & Time</label>
                                                        <input type="datetime-local" class="form-control" id="followup_date" name="followup_date" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label for="followup_attachment" class="form-label">Attachment (optional)</label>
                                                        <input type="file" class="form-control" id="followup_attachment" name="followup_attachment">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label for="followup_details" class="form-label">Remarks</label>
                                                        <textarea class="form-control" id="followup_details" name="followup_details" rows="3" required></textarea>
                                                    </div>
                                                    <div class="col-md-6 text-md-end">
                                                        <button type="submit" class="btn btn-success">
                                                            <i class="fas fa-plus me-1"></i>Add Followup
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

        <?php elseif ($action === 'create' || $action === 'edit'): ?>
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="card">
                        <div class="card-header form-card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-plus me-2"></i><?php echo $action === 'edit' ? 'Edit Task' : 'Create New Task'; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="needs-validation" novalidate enctype="multipart/form-data">
                                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                                <?php if ($action === 'edit' && $task): ?>
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <?php endif; ?>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Task Name *</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="<?php echo $task ? htmlspecialchars($task['name']) : ''; ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="company_name" class="form-label">Company Name</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name"
                                               value="<?php echo $task ? htmlspecialchars($task['company_name'] ?? '') : ''; ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="Open" <?php echo ($task && $task['status'] === 'Open') ? 'selected' : ''; ?>>Open</option>
                                            <option value="WIP" <?php echo ($task && $task['status'] === 'WIP') ? 'selected' : ''; ?>>WIP</option>
                                            <option value="Won" <?php echo ($task && $task['status'] === 'Won') ? 'selected' : ''; ?>>Won</option>
                                            <option value="Drop" <?php echo ($task && $task['status'] === 'Drop') ? 'selected' : ''; ?>>Drop</option>
                                            <option value="Complete" <?php echo ($task && $task['status'] === 'Complete') ? 'selected' : ''; ?>>Complete</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="type" class="form-label">Type</label>
                                        <select class="form-select" id="type" name="type">
                                            <option value="Hot" <?php echo ($task && $task['type'] === 'Hot') ? 'selected' : ''; ?>>Hot</option>
                                            <option value="Warm" <?php echo ($task && $task['type'] === 'Warm') || !$task ? 'selected' : ''; ?>>Warm</option>
                                            <option value="Cold" <?php echo ($task && $task['type'] === 'Cold') ? 'selected' : ''; ?>>Cold</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="location" class="form-label">Location</label>
                                        <input type="text" class="form-control" id="location" name="location"
                                               value="<?php echo $task ? htmlspecialchars($task['location'] ?? '') : ''; ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="next_followup_date" class="form-label">Next Followup Date</label>
                                        <input type="date" class="form-control" id="next_followup_date" name="next_followup_date"
                                               value="<?php echo $task ? ($task['next_followup_date'] ?? '') : ''; ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="next_followup_time" class="form-label">Next Followup Time</label>
                                        <input type="time" class="form-control" id="next_followup_time" name="next_followup_time"
                                               value="<?php echo $task ? ($task['next_followup_time'] ?? '') : ''; ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Mobile Numbers</label>
                                        <div class="dynamic-field-group" data-field-name="phone_numbers[]" data-placeholder="Enter mobile number" data-validate="phone">
                                            <div class="dynamic-fields">
                                                <?php
                                                $phonesToRender = !empty($taskPhones) ? $taskPhones : [''];
                                                foreach ($phonesToRender as $phone):
                                                ?>
                                                <div class="input-group mb-2">
                                                    <input type="text" class="form-control" name="phone_numbers[]" placeholder="Enter mobile number" value="<?php echo htmlspecialchars($phone); ?>">
                                                    <button type="button" class="btn btn-outline-danger btn-remove-field" title="Remove"><i class="fas fa-trash"></i></button>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-add-field">
                                                <i class="fas fa-plus"></i> Add number
                                            </button>
                                            <small class="form-text text-muted">Add multiple phone numbers (optional).</small>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Email Addresses</label>
                                        <div class="dynamic-field-group" data-field-name="emails[]" data-placeholder="Enter email address" data-validate="email">
                                            <div class="dynamic-fields">
                                                <?php
                                                $emailsToRender = !empty($taskEmails) ? $taskEmails : [''];
                                                foreach ($emailsToRender as $email):
                                                ?>
                                                <div class="input-group mb-2">
                                                    <input type="email" class="form-control" name="emails[]" placeholder="Enter email address" value="<?php echo htmlspecialchars($email); ?>">
                                                    <button type="button" class="btn btn-outline-danger btn-remove-field" title="Remove"><i class="fas fa-trash"></i></button>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-add-field">
                                                <i class="fas fa-plus"></i> Add email
                                            </button>
                                            <small class="form-text text-muted">Add multiple email addresses (optional).</small>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="requirements" class="form-label">Requirements</label>
                                        <textarea class="form-control" id="requirements" name="requirements" rows="3"
                                                  placeholder="Describe the task requirements, goals, or notes"><?php echo $task ? htmlspecialchars($task['requirements'] ?? '') : ''; ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <h6 class="form-section-label mb-3">Attachments</h6>
                                        <div class="attachments-dynamic-group">
                                            <table class="attachments-table table table-hover align-middle mb-3">
                                                <thead>
                                                    <tr>
                                                        <th style="width:80px;">S.No</th>
                                                        <th style="width:25%;">Name</th>
                                                        <th style="width:30%;">Remarks</th>
                                                        <th style="width:35%;">Upload Document</th>
                                                        <th style="width:60px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody class="attachments-tbody">
                                                    <tr data-attachment-row="true">
                                                        <td class="attachment-sno">1</td>
                                                        <td>
                                                            <input type="text" class="form-control form-control-sm" name="attachment_names[]" placeholder="e.g., Receipt">
                                                        </td>
                                                        <td>
                                                            <textarea class="form-control form-control-sm" name="attachment_remarks[]" rows="2" placeholder="Remarks (optional)"></textarea>
                                                        </td>
                                                        <td>
                                                            <input type="file" class="form-control form-control-sm" name="attachments[]">
                                                        </td>
                                                        <td class="text-end">
                                                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-attachment" title="Remove">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>

                                                    <tr data-attachment-template="true" class="d-none">
                                                        <td class="attachment-sno"></td>
                                                        <td>
                                                            <input type="text" class="form-control form-control-sm" name="attachment_names[]" placeholder="e.g., Receipt">
                                                        </td>
                                                        <td>
                                                            <textarea class="form-control form-control-sm" name="attachment_remarks[]" rows="2" placeholder="Remarks (optional)"></textarea>
                                                        </td>
                                                        <td>
                                                            <input type="file" class="form-control form-control-sm" name="attachments[]">
                                                        </td>
                                                        <td class="text-end">
                                                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-attachment" title="Remove">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>

                                            <div class="d-flex">
                                                <button type="button" class="btn btn-sm btn-outline-primary btn-add-attachment">
                                                    <i class="fas fa-plus me-1"></i>Add Attachment
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6 pt-3">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-save me-2"></i><?php echo $action === 'edit' ? 'Update Task' : 'Create Task'; ?>
                                        </button>
                                    </div>
                                    <div class="col-md-6 pt-3 text-md-end">
                                        <a href="task.php" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if ($action === 'edit' && $task): ?>
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Attachments</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($taskAttachments)): ?>
                                    <div class="list-group">
                                        <?php foreach ($taskAttachments as $att): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($att['name']); ?></h6>
                                                    <?php if ($att['remarks']): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($att['remarks']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                                    <input type="hidden" name="action" value="delete_attachment">
                                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                    <input type="hidden" name="attachment_id" value="<?php echo $att['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted mb-0">No attachments yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('taskTable')) {
                $('#taskTable').DataTable({
                    pageLength: 10,
                    order: [[0, 'asc']],
                    columnDefs: [
                        { orderable: false, targets: 5 }
                    ]
                });
            }

            if (document.getElementById('taskAttachmentsTable')) {
                $('#taskAttachmentsTable').DataTable({
                    pageLength: 10,
                    order: [[0, 'asc']],
                    columnDefs: [
                        { orderable: false, targets: [3, 4] }
                    ]
                });
            }

            if (document.getElementById('taskFollowupsTable')) {
                $('#taskFollowupsTable').DataTable({
                    pageLength: 10,
                    order: [[0, 'desc']],
                    columnDefs: [
                        { orderable: false, targets: [1] }
                    ]
                });
            }
        });
    </script>
</body>
</html>
