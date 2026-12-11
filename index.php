<?php
/**
 * Public Landing Page
 */
$pageTitle = 'Home';
$useSidebar = false;
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
$totalCases = (int)$pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$resolvedCases = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();
$activeCases = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('Pending', 'Under Investigation')")->fetchColumn();
?>

<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-badge">Official Citizen Safety &amp; Reporting Portal</span>
                <h1 class="display-5 fw-bold mb-3">Report Crimes Securely. Track Justice Transparently.</h1>
                <p class="lead text-light opacity-75 mb-4">
                    Submit complaints online with evidence, opt for anonymous reporting when needed,
                    and monitor investigation updates in real time with a unique tracking ID.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?= e(BASE_URL) ?>/citizen/submit_complaint.php" class="btn btn-primary btn-lg px-4">
                            File a Complaint
                        </a>
                    <?php else: ?>
                        <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-primary btn-lg px-4">
                            Register &amp; Report
                        </a>
                        <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-outline-light btn-lg px-4">
                            Portal Login
                        </a>
                    <?php endif; ?>
                    <a href="<?= e(BASE_URL) ?>/track_complaint.php" class="btn btn-light btn-lg px-4 text-dark">
                        Track Complaint
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 shadow-lg bg-white text-dark p-4 rounded-4">
                    <h5 class="fw-bold mb-3 text-navy">Quick Complaint Tracker</h5>
                    <form action="<?= e(BASE_URL) ?>/track_complaint.php" method="GET">
                        <label for="quick_code" class="form-label small fw-semibold">Enter Complaint Tracking ID</label>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="quick_code" name="code"
                                   placeholder="e.g. CR-2026-0001" required>
                            <button class="btn btn-primary" type="submit">Track</button>
                        </div>
                    </form>
                    <hr>
                    <div class="row text-center g-2">
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-primary"><?= $totalCases ?></div>
                            <div class="small text-muted">Total Reports</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-warning"><?= $activeCases ?></div>
                            <div class="small text-muted">Active Cases</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-success"><?= $resolvedCases ?></div>
                            <div class="small text-muted">Resolved</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold">How the System Works</h2>
            <p class="text-muted">A transparent 3-step workflow connecting citizens, police officers, and administrators.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="panel-card p-4 h-100">
                    <span class="badge bg-primary mb-2">Step 1</span>
                    <h5 class="fw-bold">Citizen Files Complaint</h5>
                    <p class="text-muted mb-0">
                        Register securely, choose a crime category, attach image evidence, and receive a unique
                        complaint ID (e.g., <code>CR-2026-0001</code>).
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel-card p-4 h-100">
                    <span class="badge bg-primary mb-2">Step 2</span>
                    <h5 class="fw-bold">Admin Assigns Officer</h5>
                    <p class="text-muted mb-0">
                        Administrators review incoming reports, assign a dedicated police officer, and monitor
                        city-wide crime patterns with Python analytics.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel-card p-4 h-100">
                    <span class="badge bg-primary mb-2">Step 3</span>
                    <h5 class="fw-bold">Live Investigation Updates</h5>
                    <p class="text-muted mb-0">
                        Assigned officers post investigation remarks and update status from Pending to Under
                        Investigation or Resolved, notifying the citizen automatically.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
