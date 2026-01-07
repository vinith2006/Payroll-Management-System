<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/scripts/payslip_helper.php';

$token = $_GET['token'] ?? '';
if (!$token) { http_response_code(400); echo 'Missing token'; exit; }

$db = (new Database())->getConnection();
$verify = verify_payslip_token($db, $token);
if (!$verify['ok']) {
    http_response_code(403);
    echo 'Invalid or expired token: ' . htmlspecialchars($verify['reason'] ?? 'not_verified');
    exit;
}

$row = $verify['row'];
$file = $row['file_path'];
// record audit 'downloaded'
$audit = $db->prepare('INSERT INTO payslip_audit (token_id, action, ip_address, user_agent) VALUES (:tid, :action, :ip, :ua)');
$audit->execute([':tid'=>$row['id'], ':action'=>'downloaded', ':ip'=>$_SERVER['REMOTE_ADDR'] ?? '', ':ua'=>$_SERVER['HTTP_USER_AGENT'] ?? '']);

if (!file_exists($file)) { http_response_code(404); echo 'File missing'; exit; }

// Serve file as download (inline)
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($file) . '"');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
