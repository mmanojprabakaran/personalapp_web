<?php
$conn = new mysqli('localhost', 'root', '', 'personal_app');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

echo "=== ATTACHMENT TABLES SCHEMA ===\n\n";

$tables = [
    'task_attachments',
    'credential_attachments', 
    'document_attachments'
];

foreach ($tables as $table) {
    echo "TABLE: $table\n";
    echo str_repeat("-", 50) . "\n";
    
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            printf("%-20s | %-20s | %-15s | %s\n", 
                $row['Field'], 
                $row['Type'], 
                $row['Null'] == 'YES' ? 'Nullable' : 'NOT NULL',
                $row['Key'] ?: '-'
            );
        }
    }
    echo "\n";
}

$conn->close();
?>
