<?php
$page_title = 'Documents';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$user = getCurrentUser();
$user_id = $user['id'];
$action = $_GET['action'] ?? 'list';
$document_id = $_GET['id'] ?? null;
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
            $name = sanitize($_POST['name'] ?? '');
            $type = sanitize($_POST['type'] ?? '');
            $number = sanitize($_POST['number'] ?? '');
            $nominee = sanitize($_POST['nominee'] ?? '');
            $address = sanitize($_POST['address'] ?? '');
            $remarks = sanitize($_POST['remarks'] ?? '');

            // Dynamic fields
            $phone_numbers = $_POST['mobile_numbers'] ?? [];
            if (!is_array($phone_numbers)) {
                $phone_numbers = array_filter(array_map('trim', explode(',', $phone_numbers)));
            }

            $urls = $_POST['urls'] ?? [];
            if (!is_array($urls)) {
                $urls = array_filter(array_map('trim', explode(',', $urls)));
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

            $valid_urls = [];
            if (!$error) {
                foreach ($urls as $url) {
                    $url = sanitize($url);
                    if ($url === '') {
                        continue;
                    }
                    if (!isValidURL($url)) {
                        $error = 'Please enter a valid URL format.';
                        break;
                    }
                    $valid_urls[] = $url;
                }
            }

            if (empty($name) && !$error) {
                $error = 'Document name is required.';
            }

            if (!$error) {
                if ($_POST['action'] === 'create') {
                    $sql = "INSERT INTO documents (user_id, name, type, number, nominee, address, remarks) VALUES ($user_id, '$name', '$type', '$number', '$nominee', '$address', '$remarks')";

                    if ($conn->query($sql)) {
                        $document_id = $conn->insert_id;
                        $message = 'Document saved successfully!';
                        $action = 'list';
                    } else {
                        $error = 'Failed to save document.';
                    }
                } else {
                    $document_id = intval($_POST['document_id']);
                    $sql = "UPDATE documents SET name='$name', type='$type', number='$number', nominee='$nominee', address='$address', remarks='$remarks' WHERE id=$document_id AND user_id=$user_id";

                    if ($conn->query($sql)) {
                        $message = 'Document updated successfully!';
                    } else {
                        $error = 'Failed to update document.';
                    }
                }

                if (empty($error) && isset($document_id)) {
                    // Update phone numbers
                    $conn->query("DELETE FROM document_phone_numbers WHERE document_id = $document_id");
                    foreach ($valid_phones as $phone) {
                        $conn->query("INSERT INTO document_phone_numbers (document_id, phone_number) VALUES ($document_id, '$phone')");
                    }

                    // Update URLs
                    $conn->query("DELETE FROM document_urls WHERE document_id = $document_id");
                    foreach ($valid_urls as $url) {
                        $conn->query("INSERT INTO document_urls (document_id, url) VALUES ($document_id, '$url')");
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

                            $uploadedPath = uploadFile($file, 'documents/');
                            if ($uploadedPath) {
                                $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                                $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';

                                if (empty($rowName)) {
                                    $rowName = sanitize($fileName);
                                }

                                $conn->query(
                                    "INSERT INTO document_attachments (document_id, name, file_path, remarks)
                                     VALUES ($document_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                                );
                            }
                        }
                    }
                }
            }
        } elseif ($_POST['action'] === 'delete') {
            $document_id = intval($_POST['document_id']);
            if ($conn->query("DELETE FROM documents WHERE id=$document_id AND user_id=$user_id")) {
                $message = 'Document deleted successfully!';
                $action = 'list';
            } else {
                $error = 'Failed to delete document.';
            }
        } elseif ($_POST['action'] === 'add_attachment') {
            $document_id = intval($_POST['document_id']);
            $att_name = sanitize($_POST['attachment_name'] ?? '');
            $att_remarks = sanitize($_POST['attachment_remarks'] ?? '');
            
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $file = [
                    'name' => $_FILES['attachment']['name'],
                    'tmp_name' => $_FILES['attachment']['tmp_name'],
                    'error' => $_FILES['attachment']['error'],
                ];
                $uploadedPath = uploadFile($file, 'documents/');
                if ($uploadedPath) {
                    $conn->query("INSERT INTO document_attachments (document_id, name, file_path, remarks) VALUES ($document_id, '\''$att_name'\'', '\''$uploadedPath'\'', '\''$att_remarks'\'')");
                    $message = 'Attachment added successfully!';
                } else {
                    $error = 'Failed to upload attachment.';
                }
            }
        } elseif ($_POST['action'] === 'delete_attachment') {
            $attachment_id = intval($_POST['attachment_id']);
            $attRes = $conn->query("SELECT * FROM document_attachments WHERE id=$attachment_id LIMIT 1");
            if ($attRes && $attRes->num_rows > 0) {
                $att = $attRes->fetch_assoc();
                deleteFile($att['file_path']);
                $conn->query("DELETE FROM document_attachments WHERE id=$attachment_id");
                $message = 'Attachment deleted successfully!';
            }
        }
    }
}

$document = null;
$attachments = [];
$documentPhones = [];
$documentUrls = [];

if (($action === 'edit' || $action === 'view') && $document_id) {
    $document_id = intval($document_id);
    $docRes = $conn->query("SELECT * FROM documents WHERE id=$document_id AND user_id=$user_id");
    if ($docRes && $docRes->num_rows > 0) {
        $document = $docRes->fetch_assoc();
        
        $res = $conn->query("SELECT phone_number FROM document_phone_numbers WHERE document_id = $document_id");
        while ($row = $res->fetch_assoc()) {
            $documentPhones[] = $row['phone_number'];
        }

        $res = $conn->query("SELECT url FROM document_urls WHERE document_id = $document_id");
        while ($row = $res->fetch_assoc()) {
            $documentUrls[] = $row['url'];
        }

        $attRes = $conn->query("SELECT * FROM document_attachments WHERE document_id=$document_id ORDER BY id DESC");
        while ($row = $attRes->fetch_assoc()) {
            $attachments[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Personal App</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Documents Management</h1>
            <p class="page-subtitle">Store and organize your important documents.</p>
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
                <h4 class="mb-0">All Documents</h4>
                <a href="?action=create" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>New Document
                </a>
            </div>

            <div class="row g-4">
                <?php
                $result = $conn->query("SELECT * FROM documents WHERE user_id = $user_id ORDER BY created_at DESC");
                if ($result->num_rows > 0):
                    while ($doc = $result->fetch_assoc()):
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars(substr($doc['name'], 0, 30)); ?></h6>
                                <?php if ($doc['type']): ?>
                                    <p class="mb-2">
                                        <small class="text-muted">Type: <?php echo htmlspecialchars($doc['type']); ?></small>
                                    </p>
                                <?php endif; ?>
                                <?php if ($doc['number']): ?>
                                    <p class="mb-2">
                                        <small class="text-muted">Number: <?php echo htmlspecialchars($doc['number']); ?></small>
                                    </p>
                                <?php endif; ?>
                                <p class="text-muted mb-3">
                                    <small>Created <?php echo formatDate($doc['created_at']); ?></small>
                                </p>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex gap-2">
                                    <a href="?action=view&id=<?php echo $doc['id']; ?>" class="btn btn-outline-info btn-sm flex-fill">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                    <a href="?action=edit&id=<?php echo $doc['id']; ?>" class="btn btn-outline-warning btn-sm flex-fill">
                                        <i class="fas fa-edit me-1"></i>Edit
                                    </a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('\''Delete?'\'');" class="flex-fill">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                            <i class="fas fa-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php
                    endwhile;
                else:
                ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-file"></i></div>
                            <h5>No Documents Found</h5>
                            <p>Start by saving your first document.</p>
                            <a href="?action=create" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add Document
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($action === 'create' || $action === 'edit'): ?>
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header form-card-header">
                            <h5 class="card-title mb-0"><?php echo $action === 'edit' ? 'Edit Document' : 'New Document'; ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="needs-validation" enctype="multipart/form-data" novalidate>
                                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                                <?php if ($action === 'edit' && $document): ?>
                                    <input type="hidden" name="document_id" value="<?php echo $document['id']; ?>">
                                <?php endif; ?>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Document Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" value="<?php echo $document ? htmlspecialchars($document['name']) : ''; ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="type" class="form-label">Document Type</label>
                                        <input type="text" class="form-control" id="type" name="type" value="<?php echo $document ? htmlspecialchars($document['type']) : ''; ?>" placeholder="e.g., Passport, License">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="number" class="form-label">Document Number</label>
                                        <input type="text" class="form-control" id="number" name="number" value="<?php echo $document ? htmlspecialchars($document['number']) : ''; ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="nominee" class="form-label">Nominee</label>
                                        <input type="text" class="form-control" id="nominee" name="nominee" value="<?php echo $document ? htmlspecialchars($document['nominee']) : ''; ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Mobile Numbers</label>
                                        <div class="dynamic-field-group" data-field-name="mobile_numbers[]" data-placeholder="Enter mobile number" data-validate="phone">
                                            <div class="dynamic-fields">
                                                <?php
                                                $phonesToRender = !empty($documentPhones) ? $documentPhones : [''];
                                                foreach ($phonesToRender as $phone):
                                                ?>
                                                <div class="input-group mb-2">
                                                    <input type="text" class="form-control" name="mobile_numbers[]" placeholder="Enter mobile number" value="<?php echo htmlspecialchars($phone); ?>">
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
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="2"><?php echo $document ? htmlspecialchars($document['address']) : ''; ?></textarea>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">URLs</label>
                                        <div class="dynamic-field-group" data-field-name="urls[]" data-placeholder="Enter URL" data-validate="url">
                                            <div class="dynamic-fields">
                                                <?php
                                                $urlsToRender = !empty($documentUrls) ? $documentUrls : [''];
                                                foreach ($urlsToRender as $url):
                                                ?>
                                                <div class="input-group mb-2">
                                                    <input type="url" class="form-control" name="urls[]" placeholder="Enter URL" value="<?php echo htmlspecialchars($url); ?>">
                                                    <button type="button" class="btn btn-outline-danger btn-remove-field" title="Remove"><i class="fas fa-trash"></i></button>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-add-field">
                                                <i class="fas fa-plus"></i> Add URL
                                            </button>
                                            <small class="form-text text-muted">Add multiple URLs (optional).</small>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="remarks" class="form-label">Remarks</label>
                                        <textarea class="form-control" id="remarks" name="remarks" rows="2"><?php echo $document ? htmlspecialchars($document['remarks']) : ''; ?></textarea>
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
                                                            <input type="text" class="form-control form-control-sm" name="attachment_names[]" placeholder="e.g., Scan">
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
                                                            <input type="text" class="form-control form-control-sm" name="attachment_names[]" placeholder="e.g., Scan">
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
                                            <i class="fas fa-save me-2"></i><?php echo $action === 'edit' ? 'Update Document' : 'Save Document'; ?>
                                        </button>
                                    </div>
                                    <div class="col-md-6 pt-3 text-md-end">
                                        <a href="document.php" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if ($action === 'edit' && $document): ?>
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Attachments</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($attachments)): ?>
                                    <div class="list-group">
                                        <?php foreach ($attachments as $att): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($att['name']); ?></h6>
                                                    <?php if ($att['remarks']): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($att['remarks']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('\''Delete?'\'');">
                                                    <input type="hidden" name="action" value="delete_attachment">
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

        <?php elseif ($action === 'view' && $document): ?>
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($document['name']); ?></h5>
                            <div class="d-flex gap-2">
                                <a href="?action=edit&id=<?php echo $document['id']; ?>" class="btn btn-outline-warning btn-sm">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                                <a href="document.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i>Back
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <h6 class="view-field-label">Type</h6>
                                    <p><?php echo htmlspecialchars($document['type'] ?: '-'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="view-field-label">Number</h6>
                                    <p><?php echo htmlspecialchars($document['number'] ?: '-'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="view-field-label">Nominee</h6>
                                    <p><?php echo htmlspecialchars($document['nominee'] ?: '-'); ?></p>
                                </div>

                                <?php if (!empty($documentPhones)): ?>
                                    <div class="col-md-6">
                                        <h6 class="view-field-label">Mobile Numbers</h6>
                                        <ul class="list-unstyled mb-0">
                                            <?php foreach ($documentPhones as $phone): ?>
                                                <li><?php echo htmlspecialchars($phone); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <?php if ($document['address']): ?>
                                    <div class="col-12">
                                        <h6 class="view-field-label">Address</h6>
                                        <p><?php echo nl2br(htmlspecialchars($document['address'])); ?></p>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($documentUrls)): ?>
                                    <div class="col-md-6">
                                        <h6 class="view-field-label">URLs</h6>
                                        <ul class="list-unstyled mb-0">
                                            <?php foreach ($documentUrls as $url): ?>
                                                <li><a href="<?php echo htmlspecialchars($url); ?>" target="_blank"><?php echo htmlspecialchars(parse_url($url, PHP_URL_HOST) ?: $url); ?></a></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <?php if ($document['remarks']): ?>
                                    <div class="col-12">
                                        <h6 class="view-field-label">Remarks</h6>
                                        <p><?php echo nl2br(htmlspecialchars($document['remarks'])); ?></p>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($attachments)): ?>
                                    <div class="col-12">
                                        <h6 class="view-field-label">Attachments</h6>
                                        <table id="documentAttachmentsTable" class="table table-hover mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Remarks</th>
                                                    <th>File</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($attachments as $att): ?>
                                                    <tr>
                                                        <td>
                                                            <i class="fas fa-paperclip me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($att['name']); ?>
                                                        </td>
                                                        <td><?php echo $att['remarks'] ? htmlspecialchars($att['remarks']) : '-'; ?></td>
                                                        <td>
                                                            <a href="<?php echo BASE_URL . 'uploads/' . ltrim($att['file_path'], '/'); ?>"
                                                               target="_blank" class="btn btn-sm btn-outline-info">
                                                                <i class="fas fa-download me-1"></i>Download
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('documentAttachmentsTable')) {
                $('#documentAttachmentsTable').DataTable({
                    pageLength: 10,
                    order: [[0, 'asc']],
                    columnDefs: [
                        { orderable: false, targets: [2] }
                    ]
                });
            }
        });
    </script>
</body>
</html>
