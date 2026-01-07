<?php
// Create a sample payslip for the most recent payroll row and print token + URLs
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/payslip_helper.php';

$db = (new Database())->getConnection();
// find a payroll row (latest)
$stmt = $db->query("SELECT p.*, e.first_name, e.last_name, e.user_id FROM payroll p JOIN employees e ON p.employee_id = e.id ORDER BY p.id DESC LIMIT 1");
$prow = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$prow) { echo "No payroll rows found.\n"; exit(1); }

$payroll_id = $prow['id'];
$employee_id = $prow['employee_id'];

$outdir = __DIR__ . '/../storage/payslips';
if (!is_dir($outdir)) mkdir($outdir, 0755, true);
$filename = sprintf('payslip_%d_%s.pdf', $payroll_id, $prow['month']);
$path = $outdir . '/' . $filename;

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
    $ok = false;
    // Prefer mPDF if available
    if (class_exists('\\Mpdf\\Mpdf')) {
        try {
            $mpdf = new \Mpdf\Mpdf();
            $html = '<h1>Payslip</h1>';
            foreach ($lines as $ln) $html .= '<div>' . htmlentities($ln) . '</div>';
            $mpdf->WriteHTML($html);
            $mpdf->Output($path, \Mpdf\Output\Destination::FILE);
            $ok = file_exists($path);
        } catch (Exception $e) {
            echo "mPDF generate failed: " . $e->getMessage() . "\n";
        }
    }
    if (!$ok) {
        generate_minimal_pdf($lines, $path);
    }
}

try {
    $tok = create_payslip_token($db, $payroll_id, $employee_id, $path, 60*60*24);
} catch (Exception $e) {
    echo "Error creating payslip token: " . $e->getMessage() . "\n";
    echo "Common causes: PHP OpenSSL extension disabled or misconfigured. On Windows/XAMPP enable php_openssl in php.ini and restart Apache/PHP.\n";
    exit(1);
}
echo "Created token: " . $tok['token'] . "\n";
echo "Download URL: http://localhost/payroll-management/download_payslip.php?token=" . $tok['token'] . "\n";
echo "Verify URL: http://localhost/payroll-management/dashboard/verify_payslip.php?token=" . $tok['token'] . "\n";

// Optionally email the token to user's email if available
$userEmail = null;
if (!empty($prow['user_id'])) {
    $u = $db->prepare('SELECT email FROM users WHERE id = :id LIMIT 1');
    $u->execute([':id'=>$prow['user_id']]);
    $uu = $u->fetch(PDO::FETCH_ASSOC);
    if ($uu) $userEmail = $uu['email'];
}

if ($userEmail) {
    $subject = 'Your Payslip for ' . $prow['month'];
    $body = '<p>Dear ' . htmlentities($prow['first_name']) . ',</p>';
    $body .= '<p>Your payslip is available. Download it here: <a href="' . 'http://localhost/payroll-management/download_payslip.php?token=' . $tok['token'] . '">Download Payslip</a></p>';
    $body .= '<p>Or verify authenticity: <a href="' . 'http://localhost/payroll-management/dashboard/verify_payslip.php?token=' . $tok['token'] . '">Verify Payslip</a></p>';
    $sent = send_payslip_email($userEmail, $subject, $body);
    echo "Email sent: " . ($sent ? 'ok' : 'failed') . " to $userEmail\n";
} else {
    echo "No user email found for this payroll's employee.\n";
}
