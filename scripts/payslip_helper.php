<?php
// Minimal payslip helper: create a very small single-page PDF, manage RSA keystore, sign file, create tokens.
require_once __DIR__ . '/../config/database.php';

function ensure_keystore($db) {
    $r = $db->query("SELECT * FROM keystore ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($r) return $r;

    // generate RSA key pair (2048)
    $res = openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
    if ($res === false) {
        throw new Exception('Unable to generate RSA keypair using OpenSSL. Ensure the PHP OpenSSL extension is enabled and configured.');
    }
    if (!openssl_pkey_export($res, $priv)) {
        throw new Exception('Unable to export generated private key. Check OpenSSL configuration.');
    }
    $details = openssl_pkey_get_details($res);
    if ($details === false || empty($details['key'])) {
        throw new Exception('Unable to get public key details from generated key.');
    }
    $pub = $details['key'];

    $stmt = $db->prepare("INSERT INTO keystore (private_key, public_key) VALUES (:priv, :pub)");
    $stmt->execute([':priv'=>$priv, ':pub'=>$pub]);
    return $db->query("SELECT * FROM keystore ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
}

function generate_minimal_pdf($text_lines, $out_path) {
    // Very minimal PDF generator for one page with monospaced text.
    // Not feature-rich; suitable for MVP.
    $lines = is_array($text_lines) ? $text_lines : explode("\n", (string)$text_lines);
    $contents = "%PDF-1.1\n";
    // create content stream
    $stream = "BT /F1 12 Tf 50 750 Td ";
    foreach ($lines as $i => $ln) {
        $y = 750 - ($i * 14);
        $escaped = str_replace(['\\','(' ,')'], ['\\\\','\(','\)'], $ln);
        $stream .= sprintf('(%s) Tj 0 -14 Td ', $escaped);
    }
    $stream = rtrim($stream) . " ET\n";
    $stream_len = strlen($stream);

    $objects = [];
    $obj_id = 1;
    // Catalog
    $objects[$obj_id] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"; $obj_id++;
    // Pages
    $objects[$obj_id] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"; $obj_id++;
    // Page
    $objects[$obj_id] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n"; $obj_id++;
    // Font
    $objects[$obj_id] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n"; $obj_id++;
    // Content stream
    $objects[$obj_id] = "5 0 obj\n<< /Length $stream_len >>\nstream\n$stream\nendstream\nendobj\n"; $obj_id++;

    $xref = [];
    $offset = strlen($contents);
    foreach ($objects as $i => $o) {
        $xref[$i] = $offset;
        $contents .= $o;
        $offset += strlen($o);
    }

    $xref_offset = $offset;
    $contents .= "xref\n0 " . (count($objects)+1) . "\n0000000000 65535 f \n";
    for ($i=1;$i<=count($objects);$i++) {
        $contents .= sprintf("%010d 00000 n \n", $xref[$i]);
    }
    $contents .= "trailer\n<< /Size " . (count($objects)+1) . " /Root 1 0 R >>\nstartxref\n$xref_offset\n%%EOF\n";

    file_put_contents($out_path, $contents);
    return file_exists($out_path);
}

function create_payslip_token($db, $payroll_id, $employee_id, $file_path, $expires_seconds = 86400) {
    // ensure keystore
    $ks = ensure_keystore($db);
    $priv = $ks['private_key'];
    $pub = $ks['public_key'];

    $data = file_get_contents($file_path);
    $hash = hash('sha256', $data, true);
    openssl_sign($hash, $signature, $priv, OPENSSL_ALGO_SHA256);
    $sig_b64 = base64_encode($signature);

    // token = random hex + timestamp
    $token = bin2hex(random_bytes(16));
    $expires_at = date('Y-m-d H:i:s', time() + $expires_seconds);

    $stmt = $db->prepare("INSERT INTO payslip_tokens (token, payroll_id, employee_id, file_path, signature, expires_at) VALUES (:token, :payroll_id, :employee_id, :file_path, :signature, :expires_at)");
    $stmt->execute([
        ':token'=>$token, ':payroll_id'=>$payroll_id, ':employee_id'=>$employee_id,
        ':file_path'=>$file_path, ':signature'=>$sig_b64, ':expires_at'=>$expires_at
    ]);

    $id = $db->lastInsertId();
    return ['id'=>$id,'token'=>$token,'signature'=>$sig_b64,'expires_at'=>$expires_at, 'public_key'=>$pub];
}

function verify_payslip_token($db, $token) {
    $stmt = $db->prepare("SELECT pt.*, k.public_key FROM payslip_tokens pt LEFT JOIN keystore k ON 1=1 WHERE pt.token = :token LIMIT 1");
    $stmt->execute([':token'=>$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return ['ok'=>false,'reason'=>'token_not_found'];
    if (strtotime($row['expires_at']) < time()) return ['ok'=>false,'reason'=>'expired'];
    if (!file_exists($row['file_path'])) return ['ok'=>false,'reason'=>'file_missing'];
    $data = file_get_contents($row['file_path']);
    $hash = hash('sha256', $data, true);
    $sig = base64_decode($row['signature']);
    $pub = $row['public_key'];
    $res = openssl_verify($hash, $sig, $pub, OPENSSL_ALGO_SHA256);
    return ['ok'=>$res === 1, 'verify_result'=>$res, 'row'=>$row];
}

function send_payslip_email($to_email, $subject, $html_body, $from_email = null) {
    // Minimal mail sender using PHP mail(). For production use a proper mailer (PHPMailer/SMTP).
    $from = $from_email ?: 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=utf-8';
    $headers[] = 'From: ' . $from;
    $hdr = implode("\r\n", $headers);
    // Note: on Windows/XAMPP this may need additional configuration to send mail.
    return mail($to_email, $subject, $html_body, $hdr);
}
