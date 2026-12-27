<?php
$conn = new mysqli('localhost', 'root', '', 'personal_app');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$tables = ['task_attachments', 'credential_attachments', 'document_attachments'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✓ $table exists\n";
    } else {
        echo "✗ $table MISSING\n";
    }
}
$conn->close();
?>
