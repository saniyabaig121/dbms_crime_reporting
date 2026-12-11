<?php
/**
 * Track Complaint by Unique ID (Supports standard GET search and AJAX live search)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
$code = strtoupper(trim($_GET['code'] ?? ''));

/**
 * Helper to fetch public-safe complaint tracking details.
 */
function fetchComplaintForTracking(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare(
        "SELECT c.id, c.complaint_code, c.title, c.incident_date, c.location,
                c.is_anonymous, c.status, c.created_at,
                ct.name AS category_name,
                u_off.full_name AS officer_name
         FROM complaints c
         INNER JOIN crime_types ct ON c.crime_type_id = ct.id
         LEFT JOIN assignments a ON c.id = a.complaint_id
         LEFT JOIN users u_off ON a.officer_id = u_off.id
         WHERE c.complaint_code = :code
         LIMIT 1"
    );
    $stmt->execute([':code' => $code]);
    $complaint = $stmt->fetch();

    if (!$complaint) {
        return null;
    }

    $logStmt = $pdo->prepare(
        "SELECT sl.old_status, sl.new_status, sl.remarks, sl.created_at
         FROM status_logs sl
         WHERE sl.complaint_id = :cid
         ORDER BY sl.created_at DESC, sl.id DESC"
    );
    $logStmt->execute([':cid' => $complaint['id']]);
    $logs = $logStmt->fetchAll();

    $complaint['badge_class']    = getStatusBadgeClass($complaint['status']);
    $complaint['officer_name']   = $complaint['officer_name'] ?: 'Awaiting Assignment';
    $complaint['reporter_label'] = ((int)$complaint['is_anonymous'] === 1)
        ? 'Anonymous Citizen'
        : 'Verified Citizen';

    return ['complaint' => $complaint, 'logs' => $logs];
}

// Handle AJAX JSON request for live tracking
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json');
    if ($code === '') {
        echo json_encode(['found' => false, 'message' => 'Please enter a Complaint ID.']);
        exit;
    }

    $result = fetchComplaintForTracking($pdo, $code);
    if (!$result) {
        echo json_encode(['found' => false, 'message' => 'No complaint found with ID "' . $code . '".']);
        exit;
    }

    echo json_encode([
        'found'     => true,
        'complaint' => $result['complaint'],
        'logs'      => $result['logs'],
    ]);
    exit;
}

// Handle standard page load
$trackingResult = null;
$notFoundMsg = '';
if ($code !== '') {
    $trackingResult = fetchComplaintForTracking($pdo, $code);
    if (!$trackingResult) {
        $notFoundMsg = 'No complaint record matched ID "' . $code . '". Please check the format (e.g., CR-2026-0001).';
    }
}

$pageTitle = 'Track Complaint';
$useSidebar = isLoggedIn();
require_once __DIR__ . '/includes/header.php';
?>

<div class="<?= $useSidebar ? '' : 'container py-5' ?>">
    <div class="row justify-content-center">
        <div class="<?= $useSidebar ? 'col-lg-10' : 'col-lg-8' ?>">
            <div class="panel-card p-4">
                <h4 class="fw-bold mb-1">Track Complaint Status</h4>
                <p class="text-muted small mb-4">
                    Enter your unique complaint tracking ID (example: <code>CR-2026-0001</code>) to check live investigation progress.
                </p>

                <form id="trackAjaxForm" method="GET" action="">
                    <div class="input-group input-group-lg">
                        <input type="text" class="form-control" id="complaint_code" name="code"
                               value="<?= e($code) ?>" placeholder="Enter Tracking ID (e.g., CR-2026-0002)" required>
                        <button class="btn btn-primary px-4" type="submit">Track Status</button>
                    </div>
                </form>

                <div id="trackAjaxResult">
                    <?php if ($notFoundMsg !== ''): ?>
                        <div class="alert alert-warning mt-3"><?= e($notFoundMsg) ?></div>
                    <?php elseif ($trackingResult): ?>
                        <?php $c = $trackingResult['complaint']; ?>
                        <div class="panel-card p-4 mt-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                <div>
                                    <span class="text-muted small">Tracking ID</span>
                                    <h4 class="mb-0 fw-bold"><?= e($c['complaint_code']) ?></h4>
                                </div>
                                <span class="badge <?= e($c['badge_class']) ?> fs-6"><?= e($c['status']) ?></span>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6"><strong>Title:</strong> <?= e($c['title']) ?></div>
                                <div class="col-md-6"><strong>Category:</strong> <?= e($c['category_name']) ?></div>
                                <div class="col-md-6"><strong>Location:</strong> <?= e($c['location']) ?></div>
                                <div class="col-md-6"><strong>Incident Date:</strong> <?= e($c['incident_date']) ?></div>
                                <div class="col-md-6"><strong>Assigned Officer:</strong> <?= e($c['officer_name']) ?></div>
                                <div class="col-md-6"><strong>Reported By:</strong> <?= e($c['reporter_label']) ?></div>
                            </div>
                            <hr>
                            <h6 class="fw-bold mb-3">Investigation Progress &amp; Status History</h6>
                            <?php foreach ($trackingResult['logs'] as $log): ?>
                                <div class="timeline-item">
                                    <div class="fw-semibold"><?= e($log['new_status']) ?></div>
                                    <div class="small text-muted"><?= e($log['created_at']) ?></div>
                                    <p class="mb-0 small"><?= e($log['remarks']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
