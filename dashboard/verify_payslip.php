<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../scripts/payslip_helper.php';

$token = $_GET['token'] ?? '';
if (!$token) { echo 'Missing token'; exit; }

$db = (new Database())->getConnection();
$res = verify_payslip_token($db, $token);

?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Verify Payslip</title></head><body>
    <h1>Payslip Verification</h1>
    <?php if (!$res['ok']): ?>
        <div style="color:darkred">Not valid: <?php echo htmlspecialchars($res['reason'] ?? 'verification failed'); ?></div>
    <?php else: ?>
        <div style="color:green">Valid payslip token. Signature check passed.</div>
        <h3>Details</h3>
        <ul>
            <li>Payroll ID: <?php echo htmlspecialchars($res['row']['payroll_id']); ?></li>
            <li>Employee ID: <?php echo htmlspecialchars($res['row']['employee_id']); ?></li>
            <li>Expires at: <?php echo htmlspecialchars($res['row']['expires_at']); ?></li>
        </ul>
        <p><a href="/payroll-management/download_payslip.php?token=<?php echo urlencode($token); ?>">Download signed payslip PDF</a></p>
    <?php endif; ?>
</body></html>
