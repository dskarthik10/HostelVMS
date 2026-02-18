<?php
/**
 * index.php – Visitor Registration Form
 * Displayed at the hostel gate office computer.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Visitor Registration';
$activeNav = 'home';

// Hostel blocks as defined in requirements
$blocks = ['A','B','C','D','E','F','G','H','J','K','L','M','N','P','Q','R','S','T'];

// Pull flash messages from session (set in process.php)
session_start();
$flash   = $_SESSION['flash']   ?? null;
$formOld = $_SESSION['formOld'] ?? [];
unset($_SESSION['flash'], $_SESSION['formOld']);

// Expire old check-ins on every page load (lightweight sweep)
expireOldVisitors();

include __DIR__ . '/includes/header.php';
?>

<!-- Loading overlay -->
<div id="loadingOverlay">
    <div class="text-center text-white">
        <div class="spinner-border mb-3" style="width:3rem;height:3rem" role="status"></div>
        <div class="fs-5">Processing registration…</div>
        <small>Generating QR code and visitor pass, please wait.</small>
    </div>
</div>

<!-- Page Header -->
<div class="row mb-4 align-items-center">
    <div class="col">
        <h3 class="mb-0 fw-bold">
            <i class="bi bi-person-plus-fill text-primary me-2"></i>
            Visitor Registration
        </h3>
        <p class="text-muted mb-0 small">Fill in visitor details to generate a digital visitor pass.</p>
    </div>
    <div class="col-auto">
        <a href="admin/index.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-speedometer2 me-1"></i>Admin Dashboard
        </a>
    </div>
</div>

<!-- Flash message -->
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" 
     data-autohide role="alert">
    <i class="bi bi-<?= $flash['type']==='success'?'check-circle':'exclamation-triangle' ?>-fill me-2"></i>
    <?= htmlspecialchars($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Registration Card -->
<div class="card">
    <div class="card-header card-header-primary d-flex align-items-center gap-3">
        <div class="section-icon bg-white bg-opacity-25">
            <i class="bi bi-clipboard-data text-white"></i>
        </div>
        <div>
            <h5 class="mb-0">Visitor Entry Form</h5>
            <small class="opacity-75">All fields marked * are required</small>
        </div>
    </div>

    <div class="card-body p-4">
        <form id="registrationForm" action="process.php" method="POST" novalidate>

            <!-- ── Section 1: Visitor / Parent Info ──────── -->
            <p class="form-section-title mt-1">
                <i class="bi bi-people me-1"></i>Visitor / Parent Information
            </p>
            <div class="row g-3 mb-4">

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="parent_name">
                        Parent / Visitor Name <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="parent_name" name="parent_name"
                               placeholder="e.g. Rajesh Kumar"
                               value="<?= htmlspecialchars($formOld['parent_name'] ?? '') ?>"
                               required minlength="2" maxlength="120">
                        <div class="invalid-feedback">Please enter the visitor/parent name (min 2 chars).</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="phone">
                        Phone Number <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               placeholder="9876543210 or +919876543210"
                               value="<?= htmlspecialchars($formOld['phone'] ?? '') ?>"
                               required>
                        <div class="invalid-feedback">Enter a valid 10-digit Indian mobile number.</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="email">
                        Email Address <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                               placeholder="parent@example.com"
                               value="<?= htmlspecialchars($formOld['email'] ?? '') ?>"
                               required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="visitors_count">
                        Number of Visitors <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-people-fill"></i></span>
                        <input type="number" class="form-control" id="visitors_count" name="visitors_count"
                               min="1" max="10"
                               value="<?= htmlspecialchars($formOld['visitors_count'] ?? '1') ?>"
                               required>
                        <div class="invalid-feedback">Enter a number between 1 and 10.</div>
                    </div>
                </div>

            </div>

            <!-- ── Section 2: Student Info ─────────────── -->
            <p class="form-section-title">
                <i class="bi bi-mortarboard me-1"></i>Student Information
            </p>
            <div class="row g-3 mb-4">

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="student_name">
                        Student Name <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                        <input type="text" class="form-control" id="student_name" name="student_name"
                               placeholder="e.g. Arun Kumar"
                               value="<?= htmlspecialchars($formOld['student_name'] ?? '') ?>"
                               required minlength="2" maxlength="120">
                        <div class="invalid-feedback">Please enter the student's name.</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="reg_no">
                        Register Number <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-123"></i></span>
                        <input type="text" class="form-control" id="reg_no" name="reg_no"
                               placeholder="e.g. 2021CS001"
                               value="<?= htmlspecialchars($formOld['reg_no'] ?? '') ?>"
                               required minlength="3" maxlength="30">
                        <div class="invalid-feedback">Please enter the student's register number.</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="hostel_block">
                        Hostel Block <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-building"></i></span>
                        <select class="form-select" id="hostel_block" name="hostel_block" required>
                            <option value="" disabled <?= empty($formOld['hostel_block'])?'selected':'' ?>>
                                -- Select Block --
                            </option>
                            <?php foreach ($blocks as $b): ?>
                            <option value="<?= $b ?>"
                                <?= (($formOld['hostel_block'] ?? '') === $b) ? 'selected' : '' ?>>
                                Block <?= $b ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select a hostel block.</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="purpose">
                        Purpose of Visit <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-chat-text"></i></span>
                        <input type="text" class="form-control" id="purpose" name="purpose"
                               placeholder="e.g. Personal visit, Medical, etc."
                               value="<?= htmlspecialchars($formOld['purpose'] ?? '') ?>"
                               required minlength="3" maxlength="255">
                        <div class="invalid-feedback">Please enter the purpose of visit.</div>
                    </div>
                </div>

            </div>

            <!-- ── Info alert ─────────────────────────── -->
            <div class="alert alert-info d-flex align-items-start gap-2 py-2" role="alert">
                <i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>
                <div class="small">
                    A <strong>digital visitor pass</strong> with QR code will be emailed to the parent.
                    The pass is valid for <strong>3 hours</strong> from entry time.
                    The visitor must scan the QR code at exit for check-out.
                </div>
            </div>

            <!-- ── Submit ─────────────────────────────── -->
            <div class="d-flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check2-circle me-2"></i>Register &amp; Generate Pass
                </button>
                <button type="reset" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-arrow-counterclockwise me-2"></i>Reset
                </button>
            </div>

        </form>
    </div><!-- /card-body -->
</div><!-- /card -->

<?php include __DIR__ . '/includes/footer.php'; ?>
