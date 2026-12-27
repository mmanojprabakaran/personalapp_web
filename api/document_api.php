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

// Ensure expiry_date column exists on documents table
$colCheck = $conn->query("SHOW COLUMNS FROM documents LIKE 'expiry_date'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conn->query("ALTER TABLE documents ADD COLUMN expiry_date DATE NULL AFTER nominee");
}

if ($action === 'list' && $method === 'GET') {
    $type = $_GET['type'] ?? '';
    $sql = "SELECT id, name, type, number, nominee, expiry_date, created_at FROM documents WHERE user_id = $user_id";
    if ($type) {
        $type = sanitize($type);
        $sql .= " AND type = '$type'";
    }
    $sql .= " ORDER BY created_at DESC";

    $result = $conn->query($sql);
    $documents = [];
    while ($row = $result->fetch_assoc()) {
        $documents[] = $row;
    }

    apiResponse(true, 'Documents retrieved', $documents);
}

elseif ($action === 'get' && $method === 'GET') {
    $doc_id = intval($_GET['id'] ?? 0);
    if (!$doc_id) {
        apiResponse(false, 'Document ID required', null, 400);
    }

    $result = $conn->query("SELECT * FROM documents WHERE id = $doc_id AND user_id = $user_id");
    if ($result->num_rows === 0) {
        apiResponse(false, 'Document not found', null, 404);
    }

    $document = $result->fetch_assoc();
    
    // Get attachments
    $attachments = [];
    $attach_result = $conn->query("SELECT id, name, file_path, remarks FROM document_attachments WHERE document_id = $doc_id");
    while ($a = $attach_result->fetch_assoc()) {
        $attachments[] = [
            'id' => $a['id'],
            'name' => $a['name'],
            'file_url' => BASE_URL . 'uploads/' . ltrim($a['file_path'], '/'),
            'remarks' => $a['remarks']
        ];
    }
    
    $document['attachments'] = $attachments;

    // Get phone numbers
    $phones = [];
    $phone_result = $conn->query("SELECT phone_number FROM document_phone_numbers WHERE document_id = $doc_id");
    while ($p = $phone_result->fetch_assoc()) {
        $phones[] = $p['phone_number'];
    }
    $document['mobile_numbers'] = $phones;

    // Get URLs
    $urls = [];
    $url_result = $conn->query("SELECT url FROM document_urls WHERE document_id = $doc_id");
    while ($u = $url_result->fetch_assoc()) {
        $urls[] = $u['url'];
    }
    $document['urls'] = $urls;

    apiResponse(true, 'Document retrieved', $document);
}

elseif ($action === 'create' && $method === 'POST') {
    $name = sanitize($_POST['name'] ?? $input['name'] ?? '');
    $type = sanitize($_POST['type'] ?? $input['type'] ?? '');
    $number = sanitize($_POST['number'] ?? $input['number'] ?? '');
    $nominee = sanitize($_POST['nominee'] ?? $input['nominee'] ?? '');
    $expiry_date_raw = trim($_POST['expiry_date'] ?? $input['expiry_date'] ?? '');
    $expiry_date_sql = $expiry_date_raw !== '' ? "'" . sanitize($expiry_date_raw) . "'" : "NULL";
    $address = sanitize($_POST['address'] ?? $input['address'] ?? '');
    $remarks = sanitize($_POST['remarks'] ?? $input['remarks'] ?? '');
    $mobile_numbers = $_POST['mobile_numbers'] ?? $input['mobile_numbers'] ?? [];
    $urls = $_POST['urls'] ?? $input['urls'] ?? [];

    if (empty($name)) {
        apiResponse(false, 'Document name is required', null, 400);
    }

    $sql = "INSERT INTO documents (user_id, name, type, number, nominee, expiry_date, address, remarks)
            VALUES ($user_id, '$name', '$type', '$number', '$nominee', $expiry_date_sql, '$address', '$remarks')";
    
    if ($conn->query($sql)) {
        $doc_id = $conn->insert_id;

        // Save phone numbers
        if (is_string($mobile_numbers)) $mobile_numbers = explode(',', $mobile_numbers);
        if (!is_array($mobile_numbers)) $mobile_numbers = [];
        foreach ($mobile_numbers as $phone) {
            $phone = sanitize(trim($phone));
            if ($phone) {
                $conn->query("INSERT INTO document_phone_numbers (document_id, phone_number) VALUES ($doc_id, '$phone')");
            }
        }

        // Save urls
        if (is_string($urls)) $urls = explode(',', $urls);
        if (!is_array($urls)) $urls = [];
        foreach ($urls as $url) {
            $url = sanitize(trim($url));
            if ($url) {
                $conn->query("INSERT INTO document_urls (document_id, url) VALUES ($doc_id, '$url')");
            }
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

                $uploadedPath = uploadFile($file, 'documents/');
                if ($uploadedPath) {
                    $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                    $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';
                    if (empty($rowName)) $rowName = sanitize($fileName);

                    $conn->query(
                        "INSERT INTO document_attachments (document_id, name, file_path, remarks)
                         VALUES ($doc_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                    );
                }
            }
        }

        apiResponse(true, 'Document created successfully', ['document_id' => $doc_id], 201);
    } else {
        apiResponse(false, 'Failed to create document', null, 500);
    }
}

elseif ($action === 'update' && ($method === 'PUT' || $method === 'POST')) {
    $doc_id = intval($_POST['document_id'] ?? $_POST['doc_id'] ?? $input['document_id'] ?? $input['doc_id'] ?? 0);
    if (!$doc_id) {
        apiResponse(false, 'Document ID required', null, 400);
    }

    $verify = $conn->query("SELECT id FROM documents WHERE id = $doc_id AND user_id = $user_id");
    if ($verify->num_rows === 0) {
        apiResponse(false, 'Document not found', null, 404);
    }

    $name = sanitize($_POST['name'] ?? $input['name'] ?? '');
    $type = sanitize($_POST['type'] ?? $input['type'] ?? '');
    $number = sanitize($_POST['number'] ?? $input['number'] ?? '');
    $nominee = sanitize($_POST['nominee'] ?? $input['nominee'] ?? '');
    $expiry_date_raw = trim($_POST['expiry_date'] ?? $input['expiry_date'] ?? '');
    $expiry_date_sql = $expiry_date_raw !== '' ? "'" . sanitize($expiry_date_raw) . "'" : "NULL";
    $address = sanitize($_POST['address'] ?? $input['address'] ?? '');
    $remarks = sanitize($_POST['remarks'] ?? $input['remarks'] ?? '');
    $mobile_numbers = $_POST['mobile_numbers'] ?? $input['mobile_numbers'] ?? [];
    $urls = $_POST['urls'] ?? $input['urls'] ?? [];

    $sql = "UPDATE documents
            SET name='$name',
                type='$type',
                number='$number',
                nominee='$nominee',
                expiry_date=$expiry_date_sql,
                address='$address',
                remarks='$remarks'
            WHERE id = $doc_id AND user_id = $user_id";

    if ($conn->query($sql)) {
        // Update phone numbers (like web)
        $conn->query("DELETE FROM document_phone_numbers WHERE document_id = $doc_id");
        if (is_string($mobile_numbers)) $mobile_numbers = explode(',', $mobile_numbers);
        if (!is_array($mobile_numbers)) $mobile_numbers = [];
        foreach ($mobile_numbers as $phone) {
            $phone = sanitize(trim($phone));
            if ($phone) {
                $conn->query("INSERT INTO document_phone_numbers (document_id, phone_number) VALUES ($doc_id, '$phone')");
            }
        }

        // Update urls (like web)
        $conn->query("DELETE FROM document_urls WHERE document_id = $doc_id");
        if (is_string($urls)) $urls = explode(',', $urls);
        if (!is_array($urls)) $urls = [];
        foreach ($urls as $url) {
            $url = sanitize(trim($url));
            if ($url) {
                $conn->query("INSERT INTO document_urls (document_id, url) VALUES ($doc_id, '$url')");
            }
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

                $uploadedPath = uploadFile($file, 'documents/');
                if ($uploadedPath) {
                    $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                    $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';
                    if (empty($rowName)) $rowName = sanitize($fileName);

                    $conn->query(
                        "INSERT INTO document_attachments (document_id, name, file_path, remarks)
                         VALUES ($doc_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                    );
                }
            }
        }

        apiResponse(true, 'Document updated successfully');
    } else {
        apiResponse(false, 'Failed to update document', null, 500);
    }
}

elseif ($action === 'delete-attachment' && $method === 'POST') {
    $attachment_id = intval($_POST['attachment_id'] ?? $input['attachment_id'] ?? 0);
    if (!$attachment_id) {
        apiResponse(false, 'Attachment ID required', null, 400);
    }

    $verify = $conn->query(
        "SELECT da.id, da.file_path
         FROM document_attachments da
         INNER JOIN documents d ON d.id = da.document_id
         WHERE da.id = $attachment_id AND d.user_id = $user_id
         LIMIT 1"
    );

    if ($verify->num_rows === 0) {
        apiResponse(false, 'Attachment not found', null, 404);
    }

    $att = $verify->fetch_assoc();
    deleteFile($att['file_path']);
    $conn->query("DELETE FROM document_attachments WHERE id = $attachment_id");
    apiResponse(true, 'Attachment deleted successfully');
}

elseif ($action === 'delete' && $method === 'DELETE') {
    $doc_id = intval($_GET['id'] ?? $input['id'] ?? 0);
    if (!$doc_id) {
        apiResponse(false, 'Document ID required', null, 400);
    }

    if ($conn->query("DELETE FROM documents WHERE id = $doc_id AND user_id = $user_id")) {
        apiResponse(true, 'Document deleted successfully');
    } else {
        apiResponse(false, 'Failed to delete document', null, 500);
    }
}

else {
    apiResponse(false, 'Invalid action', null, 400);
}
?>
