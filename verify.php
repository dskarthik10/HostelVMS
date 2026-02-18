<?php
/**
 * verify.php
 * Opened when the QR code is scanned.
 * Handles check-out logic and displays appropriate status page.
 *
 * URL: http://localhost/hostel_vms/verify.php?id=VIS2026-001
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// ── Validate incoming Visitor ID ──────────────────────────
$visitorId = sanitize($_GET['id'] ?? '');

if (!preg_match('/^VIS\d{4}-\d{3,}$/', $visitorId)) {
    $error = 'Invalid or missing Visitor ID.';
}

$pdo = getDB();
$v   = null;

if (empty($error)) {
    $stmt = $pdo->prepare("SELECT * FROM visitors WHERE visitor_id = :vid LIMIT 1");
    $stmt->execute([':vid' => $visitorId]);
    $v = $stmt->fetch();

    if (!$v) {
        $error = 'No visitor record found for ID: ' . htmlspecialchars($visitorId);
    }
}

// ── Determine outcome & apply DB changes ─────────────────
$outcome = null; // 'success' | 'expired' | 'already_out' | 'error'

if ($v && empty($error)) {
    $now = new DateTime();

    if ($v['status'] === 'Checked Out') {
        $outcome = 'already_out';

    } elseif ($v['status'] === 'Checked In') {
        $validUntil = new DateTime($v['valid_until']);

        if ($now <= $validUntil) {
            // ── HAPPY PATH: Check-Out ──────────────────────
            $checkoutTime = date('Y-m-d H:i:s');
            $upd = $pdo->prepare(
                "UPDATE visitors
                 SET status = 'Checked Out', checkout_time = :ct
                 WHERE visitor_id = :vid AND status = 'Checked In'"
            );
            $upd->execute([':ct' => $checkoutTime, ':vid' => $visitorId]);

            // Reload
            $stmt->execute([':vid' => $visitorId]);
            $v       = $stmt->fetch();
            $outcome = 'success';

        } else {
            // ── EXPIRED ────────────────────────────────────
            $upd = $pdo->prepare(
                "UPDATE visitors SET status = 'Expired'
                 WHERE visitor_id = :vid AND status = 'Checked In'"
            );
            $upd->execute([':vid' => $visitorId]);
            $stmt->execute([':vid' => $visitorId]);
            $v       = $stmt->fetch();
            $outcome = 'expired';
        }

    } elseif ($v['status'] === 'Expired') {
        $outcome = 'expired';
    }
}

// ── Page content definitions ──────────────────────────────
$configs = [
    'success'     => [
        'bgClass'   => 'verify-success',
        'iconClass' => 'bi-check-circle-fill text-success',
        'title'     => 'Check-Out Successful',
        'badgeCls'  => 'bg-success',
        'badgeTxt'  => 'Checked Out',
    ],
    'expired'     => [
        'bgClass'   => 'verify-expired',
        'iconClass' => 'bi-x-circle-fill text-danger',
        'title'     => 'Pass Expired',
        'badgeCls'  => 'bg-danger',
        'badgeTxt'  => 'Expired',
    ],
    'already_out' => [
        'bgClass'   => 'verify-used',
        'iconClass' => 'bi-info-circle-fill text-primary',
        'title'     => 'Already Checked Out',
        'badgeCls'  => 'bg-primary',
        'badgeTxt'  => 'Checked Out',
    ],
];

$cfg       = $configs[$outcome] ?? null;
$pageTitle = $cfg['title']      ?? 'Verification Error';
// No shared header/footer – this page is shown on mobile/scanner
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> – <?= HOSTEL_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        body { background: #f1f5f9; min-height: 100vh; display:flex; align-items:center; }
    </style>
</head>
<body>
<div class="container py-4">

    <?php if (!empty($error)): ?>
    <!-- ──────────────── Error ──────────────────────── -->
    <div class="verify-card card mx-auto text-center p-5">
        <div class="verify-icon text-danger mb-3"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <h3 class="fw-bold text-danger">Verification Error</h3>
        <p class="text-muted"><?= $error ?></p>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-primary mt-3">
            <i class="bi bi-arrow-left me-2"></i>Back to Registration
        </a>
    </div>

    <?php elseif ($outcome === 'success'): ?>
    <!-- ──────────────── Check-Out Success ──────────── -->
    <div class="verify-card card mx-auto <?= $cfg['bgClass'] ?>">
        <div class="card-body text-center p-4">
            <div class="verify-icon text-success mb-2">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <h3 class="fw-bold text-success">Check-Out Successful!</h3>
            <span class="badge <?= $cfg['badgeCls'] ?> mb-3"><?= $cfg['badgeTxt'] ?></span>

            <div class="card shadow-sm mb-3">
                <div class="card-body text-start">
                    <?php
                    $rows = [
                        ['Visitor ID',      $v['visitor_id']],
                        ['Parent Name',     $v['parent_name']],
                        ['Student Name',    $v['student_name']],
                        ['Register No.',    $v['reg_no']],
                        ['Hostel Block',    'Block ' . $v['hostel_block']],
                        ['No. of Visitors', $v['visitors_count']],
                        ['Entry Time',      $v['entry_time']],
                        ['Check-Out Time',  $v['checkout_time']],
                    ];
                    foreach ($rows as [$lbl, $val]):
                    ?>
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <span class="text-muted fw-semibold"><?= $lbl ?></span>
                        <span class="fw-bold text-end"><?= htmlspecialchars((string)$val) ?></span>
                    </div>
                    <?php endforeach; ?>

                    <!-- Duration -->
                    <?php
                    $duration = formatDuration($v['entry_time'], $v['checkout_time']);
                    ?>
                    <div class="d-flex justify-content-between py-2 small">
                        <span class="text-muted fw-semibold">Duration of Visit</span>
                        <span class="fw-bold text-success"><?= htmlspecialchars($duration) ?></span>
                    </div>
                </div>
            </div>

            <div class="alert alert-success py-2 small">
                <i class="bi bi-check-circle me-2"></i>
                Visitor has been successfully checked out. Thank you for visiting!
            </div>
        </div>
    </div>

    <?php elseif ($outcome === 'expired'): ?>
    <!-- ──────────────── Expired ────────────────────── -->
    <div class="verify-card card mx-auto <?= $cfg['bgClass'] ?>">
        <div class="card-body text-center p-4">
            <div class="verify-icon text-danger mb-2">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <h3 class="fw-bold text-danger">Pass Expired</h3>
            <span class="badge <?= $cfg['badgeCls'] ?> mb-3"><?= $cfg['badgeTxt'] ?></span>

            <div class="card shadow-sm mb-3">
                <div class="card-body text-start">
                    <?php
                    $rows = [
                        ['Visitor ID',   $v['visitor_id']],
                        ['Parent Name',  $v['parent_name']],
                        ['Student Name', $v['student_name']],
                        ['Hostel Block', 'Block ' . $v['hostel_block']],
                        ['Entry Time',   $v['entry_time']],
                        ['Was Valid Until', $v['valid_until']],
                    ];
                    foreach ($rows as [$lbl, $val]):
                    ?>
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <span class="text-muted fw-semibold"><?= $lbl ?></span>
                        <span class="fw-bold text-end"><?= htmlspecialchars((string)$val) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                This visitor pass has <strong>expired</strong>. The 3-hour validity period has passed.
                Please contact the hostel office.
            </div>
        </div>
    </div>

    <?php elseif ($outcome === 'already_out'): ?>
    <!-- ──────────────── Already Checked Out ────────── -->
    <div class="verify-card card mx-auto <?= $cfg['bgClass'] ?>">
        <div class="card-body text-center p-4">
            <div class="verify-icon text-primary mb-2">
                <i class="bi bi-info-circle-fill"></i>
            </div>
            <h3 class="fw-bold text-primary">Already Checked Out</h3>
            <span class="badge <?= $cfg['badgeCls'] ?> mb-3"><?= $cfg['badgeTxt'] ?></span>

            <div class="card shadow-sm mb-3">
                <div class="card-body text-start">
                    <?php
                    $rows = [
                        ['Visitor ID',      $v['visitor_id']],
                        ['Parent Name',     $v['parent_name']],
                        ['Student Name',    $v['student_name']],
                        ['Hostel Block',    'Block ' . $v['hostel_block']],
                        ['Entry Time',      $v['entry_time']],
                        ['Check-Out Time',  $v['checkout_time'] ?? 'N/A'],
                        ['Duration',        $v['checkout_time'] ? formatDuration($v['entry_time'], $v['checkout_time']) : 'N/A'],
                    ];
                    foreach ($rows as [$lbl, $val]):
                    ?>
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <span class="text-muted fw-semibold"><?= $lbl ?></span>
                        <span class="fw-bold text-end"><?= htmlspecialchars((string)$val) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="alert alert-info py-2 small">
                <i class="bi bi-info-circle-fill me-2"></i>
                This visitor has already been checked out. Each QR code is single-use for check-out.
            </div>
        </div>
    </div>

    <?php endif; ?>

    <!-- Common footer link -->
    <div class="text-center mt-3 small text-muted">
        <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i>Back to Gate Office
        </a>
        &nbsp;|&nbsp;
        <a href="<?= BASE_URL ?>/admin/index.php" class="text-decoration-none">
            Admin Dashboard
        </a>
    </div>

</div><!-- /container -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
