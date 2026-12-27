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
    $result = $conn->query("SELECT id, name, card_number, exp_date, created_at FROM user_credentials WHERE user_id = $user_id ORDER BY created_at DESC");
    if ($result === false) {
        apiResponse(false, 'Credentials list DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
    $credentials = [];
    while ($row = $result->fetch_assoc()) {
        $card_last4 = '';
        if (!empty($row['card_number'])) {
            $card_last4 = substr($row['card_number'], -4);
        }

        // Don't return sensitive data in list
        $credentials[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'card_last4' => $card_last4,
            'exp_date' => $row['exp_date'],
            'created_at' => $row['created_at']
        ];
    }
    apiResponse(true, 'Credentials retrieved', $credentials);
}

elseif ($action === 'get' && $method === 'GET') {
    $cred_id = intval($_GET['id'] ?? 0);
    if (!$cred_id) {
        apiResponse(false, 'Credential ID required', null, 400);
    }

    $result = $conn->query("SELECT * FROM user_credentials WHERE id = $cred_id AND user_id = $user_id");
    if ($result === false) {
        apiResponse(false, 'Credential get DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
    if ($result->num_rows === 0) {
        apiResponse(false, 'Credential not found', null, 404);
    }

    $credential = $result->fetch_assoc();

    // Get phone numbers
    $phones = [];
    $phone_result = $conn->query("SELECT phone_number FROM credential_phone_numbers WHERE credential_id = $cred_id");
    if ($phone_result) {
        while ($p = $phone_result->fetch_assoc()) {
            $phones[] = $p['phone_number'];
        }
    }

    $credential['phones'] = $phones;
    
    // Get URLs
    $urls = [];
    $url_result = $conn->query("SELECT url FROM credential_urls WHERE credential_id = $cred_id");
    if ($url_result) {
        while ($u = $url_result->fetch_assoc()) $urls[] = $u['url'];
    }
    
    $credential['urls'] = $urls;

    // Get attachments
    $attachments = [];
    $att_result = $conn->query("SELECT id, name, file_path, remarks FROM credential_attachments WHERE credential_id = $cred_id ORDER BY id DESC");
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

    $credential['attachments'] = $attachments;

    apiResponse(true, 'Credential retrieved', $credential);
}

elseif ($action === 'create' && $method === 'POST') {
    $name = sanitize($_POST['name'] ?? $input['name'] ?? '');
    $card_number = sanitize($_POST['card_number'] ?? $input['card_number'] ?? '');
    $exp_date = sanitize($_POST['exp_date'] ?? $input['exp_date'] ?? '');
    $cvv = sanitize($_POST['cvv'] ?? $input['cvv'] ?? '');
    $address = sanitize($_POST['address'] ?? $input['address'] ?? '');
    $remarks = sanitize($_POST['remarks'] ?? $input['remarks'] ?? '');

    if (empty($name)) {
        apiResponse(false, 'Credential name is required', null, 400);
    }

    $sql = "INSERT INTO user_credentials (user_id, name, card_number, exp_date, cvv, address, remarks)
            VALUES ($user_id, '$name', '$card_number', '$exp_date', '$cvv', '$address', '$remarks')";
    
    if ($conn->query($sql)) {
        $cred_id = $conn->insert_id;

        // Add phone numbers (mobile_numbers[])
        $phone_numbers = $_POST['mobile_numbers'] ?? $input['mobile_numbers'] ?? [];
        if (is_string($phone_numbers)) $phone_numbers = explode(',', $phone_numbers);
        if (!is_array($phone_numbers)) $phone_numbers = [];
        foreach ($phone_numbers as $phone) {
            $phone = sanitize(trim($phone));
            if ($phone) $conn->query("INSERT INTO credential_phone_numbers (credential_id, phone_number) VALUES ($cred_id, '$phone')");
        }

        // Add URLs (urls[])
        $urls = $_POST['urls'] ?? $input['urls'] ?? [];
        if (is_string($urls)) $urls = explode(',', $urls);
        if (!is_array($urls)) $urls = [];
        foreach ($urls as $url) {
            $url = sanitize(trim($url));
            if ($url) $conn->query("INSERT INTO credential_urls (credential_id, url) VALUES ($cred_id, '$url')");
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

                $uploadedPath = uploadFile($file, 'credentials/');
                if ($uploadedPath) {
                    $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                    $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';
                    if (empty($rowName)) $rowName = sanitize($fileName);

                    $conn->query(
                        "INSERT INTO credential_attachments (credential_id, name, file_path, remarks)
                         VALUES ($cred_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                    );
                }
            }
        }

        apiResponse(true, 'Credential saved successfully', ['credential_id' => $cred_id], 201);
    } else {
        apiResponse(false, 'Failed to save credential: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

elseif ($action === 'update' && ($method === 'PUT' || $method === 'POST')) {
    $cred_id = intval($_POST['credential_id'] ?? $input['credential_id'] ?? 0);
    if (!$cred_id) {
        apiResponse(false, 'Credential ID required', null, 400);
    }

    $verify = $conn->query("SELECT id FROM user_credentials WHERE id = $cred_id AND user_id = $user_id");
    if ($verify === false) {
        apiResponse(false, 'Credential verify DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
    if ($verify->num_rows === 0) {
        apiResponse(false, 'Credential not found', null, 404);
    }

    $name = sanitize($_POST['name'] ?? $input['name'] ?? '');
    $card_number = sanitize($_POST['card_number'] ?? $input['card_number'] ?? '');
    $exp_date = sanitize($_POST['exp_date'] ?? $input['exp_date'] ?? '');
    $cvv = sanitize($_POST['cvv'] ?? $input['cvv'] ?? '');
    $address = sanitize($_POST['address'] ?? $input['address'] ?? '');
    $remarks = sanitize($_POST['remarks'] ?? $input['remarks'] ?? '');

    $sql = "UPDATE user_credentials
            SET name='$name',
                card_number='$card_number',
                exp_date='$exp_date',
                cvv='$cvv',
                address='$address',
                remarks='$remarks'
            WHERE id = $cred_id AND user_id = $user_id";

    if ($conn->query($sql)) {
        // Update phone numbers (like web)
        $conn->query("DELETE FROM credential_phone_numbers WHERE credential_id = $cred_id");
        $phone_numbers = $_POST['mobile_numbers'] ?? $input['mobile_numbers'] ?? [];
        if (is_string($phone_numbers)) $phone_numbers = explode(',', $phone_numbers);
        if (!is_array($phone_numbers)) $phone_numbers = [];
        foreach ($phone_numbers as $phone) {
            $phone = sanitize(trim($phone));
            if ($phone) $conn->query("INSERT INTO credential_phone_numbers (credential_id, phone_number) VALUES ($cred_id, '$phone')");
        }

        // Update URLs (like web)
        $conn->query("DELETE FROM credential_urls WHERE credential_id = $cred_id");
        $urls = $_POST['urls'] ?? $input['urls'] ?? [];
        if (is_string($urls)) $urls = explode(',', $urls);
        if (!is_array($urls)) $urls = [];
        foreach ($urls as $url) {
            $url = sanitize(trim($url));
            if ($url) $conn->query("INSERT INTO credential_urls (credential_id, url) VALUES ($cred_id, '$url')");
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

                $uploadedPath = uploadFile($file, 'credentials/');
                if ($uploadedPath) {
                    $rowName = isset($attachment_names[$idx]) ? sanitize($attachment_names[$idx]) : '';
                    $rowRemarks = isset($attachment_remarks[$idx]) ? sanitize($attachment_remarks[$idx]) : '';
                    if (empty($rowName)) $rowName = sanitize($fileName);

                    $conn->query(
                        "INSERT INTO credential_attachments (credential_id, name, file_path, remarks)
                         VALUES ($cred_id, '$rowName', '$uploadedPath', '$rowRemarks')"
                    );
                }
            }
        }

        apiResponse(true, 'Credential updated successfully');
    } else {
        apiResponse(false, 'Failed to update credential: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

elseif ($action === 'delete-attachment' && $method === 'POST') {
    $attachment_id = intval($_POST['attachment_id'] ?? $input['attachment_id'] ?? 0);
    if (!$attachment_id) {
        apiResponse(false, 'Attachment ID required', null, 400);
    }

    $verify = $conn->query(
        "SELECT ca.id, ca.file_path
         FROM credential_attachments ca
         INNER JOIN user_credentials uc ON uc.id = ca.credential_id
         WHERE ca.id = $attachment_id AND uc.user_id = $user_id
         LIMIT 1"
    );

    if ($verify === false) {
        apiResponse(false, 'Attachment verify DB query failed: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
    if ($verify->num_rows === 0) {
        apiResponse(false, 'Attachment not found', null, 404);
    }

    $att = $verify->fetch_assoc();
    deleteFile($att['file_path']);
    $conn->query("DELETE FROM credential_attachments WHERE id = $attachment_id");
    apiResponse(true, 'Attachment deleted successfully');
}

elseif ($action === 'delete' && $method === 'DELETE') {
    $cred_id = intval($_GET['id'] ?? $input['id'] ?? 0);
    if (!$cred_id) {
        apiResponse(false, 'Credential ID required', null, 400);
    }

    if ($conn->query("DELETE FROM user_credentials WHERE id = $cred_id AND user_id = $user_id")) {
        apiResponse(true, 'Credential deleted successfully');
    } else {
        apiResponse(false, 'Failed to delete credential: ' . ($conn->error ?? 'Unknown DB error'), null, 500);
    }
}

else {
    apiResponse(false, 'Invalid action', null, 400);
}
?>
