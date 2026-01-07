<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';

// Secure download endpoint for expense attachments
// Usage: download.php?id=<attachment_id>

if (empty($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo 'Invalid request';
    exit();
}
$att_id = (int)$_GET['id'];
$db = (new Database())->getConnection();

$stmt = $db->prepare('SELECT a.*, e.user_id FROM expense_attachments a JOIN expenses e ON a.expense_id = e.id WHERE a.id = :id');
$stmt->execute([':id'=>$att_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    http_response_code(404);
    echo 'File not found';
    exit();
}

// Authorization: owner or manager/admin
$isOwner = ($_SESSION['user_id'] == $row['user_id']);
$isManager = in_array($_SESSION['role'], ['manager','admin']);
if (!($isOwner || $isManager)) {
    http_response_code(403);
    echo 'Forbidden';
    exit();
}

$relative = $row['file_path'];
$baseDir = realpath(__DIR__ . '/../../assets/uploads/expenses');
$filePath = realpath(__DIR__ . '/../../' . $relative);
// Ensure the file resides within the uploads directory
if ($filePath === false || strpos($filePath, $baseDir) !== 0) {
    http_response_code(403);
    echo 'Invalid file location';
    exit();
}

if (!is_readable($filePath)) {
    http_response_code(404);
    echo 'File not available';
    exit();
}

$origName = $row['original_name'] ?: basename($filePath);
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $filePath) : mime_content_type($filePath);
finfo_close($finfo);

header('Content-Description: File Transfer');
header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . basename($origName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private');
readfile($filePath);
exit();
