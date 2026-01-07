<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
require_once __DIR__ . '/../../scripts/payslip_helper.php';

// Employees only
if ($_SESSION['role'] !== 'employee') {
    header('Location: ../employee/index.php'); exit();
}

$db = (new Database())->getConnection();
$payroll_id = isset($_GET['payroll_id']) ? (int)$_GET['payroll_id'] : 0;
$employee_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : null;

if (!$payroll_id || !$employee_id) {
    echo "Invalid request."; exit();
}

// Find payroll row
$pstmt = $db->prepare('SELECT p.*, e.first_name, e.last_name FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE p.id = :id AND p.employee_id = :emp LIMIT 1');
$pstmt->execute([':id'=>$payroll_id, ':emp'=>$employee_id]);
$prow = $pstmt->fetch(PDO::FETCH_ASSOC);
if (!$prow) { echo "Payroll not found."; exit(); }

// create payslip file path directory
$outdir = __DIR__ . '/../../storage/payslips';
if (!is_dir($outdir)) mkdir($outdir, 0755, true);
$filename = sprintf('payslip_%d_%s.pdf', $payroll_id, $prow['month']);
$path = $outdir . '/' . $filename;

// generate PDF if not exists
if (!file_exists($path)) {
    $lines = [
        "Payslip for: {$prow['first_name']} {$prow['last_name']}",
        "Payroll ID: {$prow['id']}",
        "Month: {$prow['month']}",
        "Basic: {$prow['basic_salary']}",
        "Allowances: {$prow['allowances']}",
        "Deductions: {$prow['deductions']}",
        "Overtime: {$prow['overtime']}",
        "Net Salary: {$prow['net_salary']}",
        "Generated at: " . date('Y-m-d H:i:s'),
    ];
    generate_minimal_pdf($lines, $path);
}

// create token and signature
$tok = create_payslip_token($db, $payroll_id, $employee_id, $path, 60*60*24); // 24h

// record audit creation
$audit = $db->prepare('INSERT INTO payslip_audit (token_id, action, ip_address, user_agent) VALUES (:tid, :action, :ip, :ua)');
$audit->execute([':tid'=>$tok['id'], ':action'=>'created', ':ip'=>$_SERVER['REMOTE_ADDR'] ?? '', ':ua'=>$_SERVER['HTTP_USER_AGENT'] ?? '']);

$token_url = sprintf('%s/download_payslip.php?token=%s', rtrim(dirname($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']), '/'), $tok['token']);

?>
<!doctype html>
<html><head><title>Download Payslip</title></head><body>
    <h1>Payslip Created</h1>
    <p>Your payslip for <?php echo htmlspecialchars($prow['month']); ?> is ready.</p>
    <p><a href="/payroll-management/download_payslip.php?token=<?php echo urlencode($tok['token']); ?>">Download Payslip (valid until <?php echo htmlspecialchars($tok['expires_at']); ?>)</a></p>
    <p>Verification URL: <a href="/payroll-management/dashboard/verify_payslip.php?token=<?php echo urlencode($tok['token']); ?>">Verify Payslip Authenticity</a></p>
    <p>Token: <code><?php echo htmlspecialchars($tok['token']); ?></code></p>
    <p>QR (external): <img src="https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=<?php echo urlencode('http://'.$_SERVER['HTTP_HOST'].'/payroll-management/dashboard/verify_payslip.php?token='.$tok['token']); ?>" alt="QR"></p>
</body></html>
