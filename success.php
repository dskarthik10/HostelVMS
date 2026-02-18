<?php
/**
 * success.php
 * Shown after successful visitor registration.
 * Displays the visitor pass with all details + QR code.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

session_start();

$visitorId = sanitize($_GET['id'] ?? '');

// Validate visitor ID format
if (!preg_match('/^VIS\d{4}-\d{3,}$/', $visitorId)) {
    header('Location: index.php');
    exit;
}

// Fetch visitor from DB
$pdo   = getDB();
$stmt  = $pdo->prepare("SELECT * FROM visitors WHERE visitor_id = :vid LIMIT 1");
$stmt->execute([':vid' => $visitorId]);
$v = $stmt->fetch();

if (!$v) {
    header('Location: index.php');
    exit;
}

$flash     = $_SESSION['flash'] ?? null;
$pageTitle = 'Registration Successful';
$activeNav = 'home';
unset($_SESSION['flash']);

include __DIR__ . '/includes/header.php';
?>

<style>
@media print {
    .navbar, .footer, .no-print { display: none !important; }
    .pass-preview { max-width: 100%; }
}
</style>

<!-- Flash -->
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" data-autohide>
    <i class="bi bi-<?= $flash['type']==='success'?'check-circle':'exclamation-triangle' ?>-fill me-2"></i>
    <?= htmlspecialchars($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Success banner -->
<div class="text-center mb-4">
    <div class="text-success fs-1 mb-2"><i class="bi bi-check-circle-fill"></i></div>
    <h3 class="fw-bold">Registration Successful!</h3>
    <p class="text-muted">Visitor pass generated and emailed to <strong><?= htmlspecialchars($v['email']) ?></strong>.</p>
</div>

<div class="row justify-content-center g-4">

    <!-- ── Visitor Pass ── -->
    <div class="col-lg-6">
        <div class="pass-preview shadow">
            <!-- Pass header -->
            <div class="pass-header">
                <div class="mb-1">
                    <i class="bi bi-building-check fs-3"></i>
                </div>
                <h4><?= strtoupper(HOSTEL_NAME) ?></h4>
                <small>DIGITAL VISITOR PASS</small>
                <div>
                    <span class="pass-id-badge"><?= htmlspecialchars($v['visitor_id']) ?></span>
                </div>
            </div>

            <!-- Status bar -->
            <div class="text-center py-2 fw-semibold small
                <?= $v['status']==='Checked In'?'bg-success-subtle text-success':'bg-secondary-subtle text-secondary' ?>">
                <i class="bi bi-circle-fill me-1" style="font-size:.5rem;vertical-align:middle"></i>
                <?= htmlspecialchars($v['status']) ?>
            </div>

            <!-- Fields -->
            <div class="pass-body">
                <?php
                $fields = [
                    ['Parent / Visitor',  $v['parent_name']],
                    ['Phone',             $v['phone']],
                    ['Email',             $v['email']],
                    ['No. of Visitors',   $v['visitors_count']],
                    ['Student Name',      $v['student_name']],
                    ['Register No.',      $v['reg_no']],
                    ['Hostel Block',      'Block ' . $v['hostel_block']],
                    ['Purpose',           $v['purpose']],
                    ['Entry Time',        $v['entry_time']],
                    ['Valid Until',       $v['valid_until']],
                ];
                foreach ($fields as [$label, $val]):
                ?>
                <div class="pass-field">
                    <span class="label"><?= htmlspecialchars($label) ?></span>
                    <span class="value fw-semibold"><?= htmlspecialchars((string)$val) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- QR -->
            <div class="pass-qr">
                <?php
                $qrAbsPath = __DIR__ . '/' . ($v['qr_path'] ?? '');
                if ($v['qr_path'] && file_exists($qrAbsPath)):
                ?>
                <img src="<?= BASE_URL . '/' . htmlspecialchars($v['qr_path']) ?>"
                     alt="QR Code" style="width:150px;height:150px">
                <div class="small text-muted mt-1">Scan to verify / check-out</div>
                <?php else: ?>
                <div class="text-muted small">QR code not available</div>
                <?php endif; ?>
            </div>

            <!-- Note -->
            <div class="pass-note">
                ⚠ &nbsp; PASS VALID FOR 3 HOURS ONLY &nbsp; ⚠
            </div>
        </div><!-- /pass-preview -->
    </div>

    <!-- ── Action buttons & info ── -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-lightning-fill text-warning me-2"></i>Quick Actions
                </h5>

                <div class="d-grid gap-3">
                    <?php if ($v['pass_path'] && file_exists(__DIR__.'/'.$v['pass_path'])): ?>
                    <a href="<?= BASE_URL . '/' . htmlspecialchars($v['pass_path']) ?>"
                       class="btn btn-outline-primary" download>
                        <i class="bi bi-download me-2"></i>Download Visitor Pass (PNG)
                    </a>
                    <?php endif; ?>

                    <button id="printPassBtn" class="btn btn-outline-secondary no-print">
                        <i class="bi bi-printer me-2"></i>Print Pass
                    </button>

                    <a href="<?= BASE_URL ?>/verify.php?id=<?= urlencode($v['visitor_id']) ?>"
                       class="btn btn-outline-success">
                        <i class="bi bi-qr-code-scan me-2"></i>Test Verify / Check-Out Link
                    </a>

                    <a href="index.php" class="btn btn-primary no-print">
                        <i class="bi bi-plus-circle me-2"></i>Register Another Visitor
                    </a>

                    <a href="admin/index.php" class="btn btn-outline-dark no-print">
                        <i class="bi bi-speedometer2 me-2"></i>Go to Admin Dashboard
                    </a>
                </div>

                <hr class="my-4">

                <!-- Visit summary card -->
                <h6 class="fw-bold mb-3 text-muted text-uppercase" style="font-size:.75rem;letter-spacing:.06em">
                    Visit Summary
                </h6>
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="rounded-3 p-3 bg-primary-subtle">
                            <div class="fs-4 fw-bold text-primary"><?= $v['visitors_count'] ?></div>
                            <div class="small text-muted">Visitor(s)</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 p-3 bg-success-subtle">
                            <div class="fs-4 fw-bold text-success">3h</div>
                            <div class="small text-muted">Valid Duration</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="rounded-3 p-3 bg-warning-subtle text-start">
                            <div class="small fw-semibold text-warning-emphasis">
                                <i class="bi bi-clock-history me-1"></i>Pass expires at:
                            </div>
                            <div class="fw-bold"><?= htmlspecialchars($v['valid_until']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div><!-- /row -->

<?php include __DIR__ . '/includes/footer.php'; ?>
