<?php
/**
 * process.php
 * Handles the Visitor Registration form POST.
 * 1. Validates + sanitises all inputs
 * 2. Checks for active duplicate entry
 * 3. Inserts record into DB
 * 4. Generates QR code
 * 5. Generates visitor pass image (GD)
 * 6. Sends email via PHPMailer
 * 7. Redirects to success page
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

session_start();

// ── Reject non-POST requests ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ── Helper: redirect back with error ──────────────────────
function redirectError(string $msg, array $old = []): void
{
    $_SESSION['flash']   = ['type' => 'danger', 'msg' => $msg];
    $_SESSION['formOld'] = $old;
    header('Location: index.php');
    exit;
}

// ── Collect & sanitise raw inputs ─────────────────────────
$raw = [
    'parent_name'    => sanitize($_POST['parent_name']    ?? ''),
    'phone'          => sanitize($_POST['phone']          ?? ''),
    'email'          => filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '',
    'visitors_count' => (int) ($_POST['visitors_count']   ?? 0),
    'student_name'   => sanitize($_POST['student_name']   ?? ''),
    'reg_no'         => sanitize($_POST['reg_no']         ?? ''),
    'hostel_block'   => sanitize($_POST['hostel_block']   ?? ''),
    'purpose'        => sanitize($_POST['purpose']        ?? ''),
];

// ── Server-side validation ─────────────────────────────────
$validBlocks = ['A','B','C','D','E','F','G','H','J','K','L','M','N','P','Q','R','S','T'];

if (strlen($raw['parent_name']) < 2) {
    redirectError('Visitor/Parent name is too short.', $raw);
}
if (!validatePhone($raw['phone'])) {
    redirectError('Invalid phone number. Enter a 10-digit Indian mobile number.', $raw);
}
if (!filter_var($raw['email'], FILTER_VALIDATE_EMAIL)) {
    redirectError('Invalid email address.', $raw);
}
if ($raw['visitors_count'] < 1 || $raw['visitors_count'] > 10) {
    redirectError('Number of visitors must be between 1 and 10.', $raw);
}
if (strlen($raw['student_name']) < 2) {
    redirectError('Student name is too short.', $raw);
}
if (strlen($raw['reg_no']) < 3) {
    redirectError('Register number is too short.', $raw);
}
if (!in_array($raw['hostel_block'], $validBlocks, true)) {
    redirectError('Invalid hostel block selected.', $raw);
}
if (strlen($raw['purpose']) < 3) {
    redirectError('Please describe the purpose of visit.', $raw);
}

// ── Check for active duplicate visit ──────────────────────
if (hasActiveVisit($raw['reg_no'])) {
    redirectError(
        'Student with Register No. ' . htmlspecialchars($raw['reg_no']) .
        ' already has an active (Checked In) visitor entry. ' .
        'Please wait for check-out or expiry.',
        $raw
    );
}

// ── Compute timestamps ────────────────────────────────────
$entryTime  = date('Y-m-d H:i:s');
$validUntil = date('Y-m-d H:i:s', strtotime($entryTime . ' +3 hours'));

// ── Generate unique Visitor ID ────────────────────────────
$visitorId = generateVisitorId();

// ── Insert into database ──────────────────────────────────
try {
    $pdo = getDB();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO visitors
            (visitor_id, parent_name, phone, email, visitors_count,
             student_name, reg_no, hostel_block, purpose,
             entry_time, valid_until, checkout_time, status)
        VALUES
            (:visitor_id, :parent_name, :phone, :email, :visitors_count,
             :student_name, :reg_no, :hostel_block, :purpose,
             :entry_time, :valid_until, NULL, 'Checked In')
    ");
    $stmt->execute([
        ':visitor_id'     => $visitorId,
        ':parent_name'    => $raw['parent_name'],
        ':phone'          => $raw['phone'],
        ':email'          => $raw['email'],
        ':visitors_count' => $raw['visitors_count'],
        ':student_name'   => $raw['student_name'],
        ':reg_no'         => $raw['reg_no'],
        ':hostel_block'   => $raw['hostel_block'],
        ':purpose'        => $raw['purpose'],
        ':entry_time'     => $entryTime,
        ':valid_until'    => $validUntil,
    ]);

    $newId = (int) $pdo->lastInsertId();

    // Fetch freshly inserted row
    $visitor = $pdo->prepare("SELECT * FROM visitors WHERE id = :id");
    $visitor->execute([':id' => $newId]);
    $visitor = $visitor->fetch();

    // ── Generate QR code ──────────────────────────────────
    $qrRelative = generateQRCode($visitorId);

    // ── Generate visitor pass image ────────────────────────
    $passRelative = generateVisitorPass($visitor);

    // ── Save paths back to DB ─────────────────────────────
    $upd = $pdo->prepare(
        "UPDATE visitors SET qr_path = :qr, pass_path = :pass WHERE id = :id"
    );
    $upd->execute([
        ':qr'   => $qrRelative,
        ':pass' => $passRelative,
        ':id'   => $newId,
    ]);

    $pdo->commit();

} catch (PDOException $e) {
    isset($pdo) && $pdo->inTransaction() && $pdo->rollBack();
    error_log('DB Error: ' . $e->getMessage());
    redirectError('A database error occurred. Please try again.', $raw);
}

// ── Send email (non-blocking; failure is logged, not fatal) ──
$emailSent = sendVisitorEmail($visitor, $passRelative);

// ── Redirect to success page ──────────────────────────────
$_SESSION['flash'] = [
    'type' => 'success',
    'msg'  => 'Visitor registered successfully! ' .
              ($emailSent ? 'Visitor pass emailed to ' . htmlspecialchars($raw['email']) . '.'
                          : 'Email could not be sent – please check PHPMailer config.'),
];

header('Location: success.php?id=' . urlencode($visitorId));
exit;
