<?php
/**
 * Login Page (Citizen, Police Officer, Admin)
 */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToRoleDashboard($_SESSION['user_role']);
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $emailValue = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($emailValue === '' || $password === '') {
            $error = 'Please enter both email and password.';
        } else {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $emailValue]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] !== 'active') {
                    $error = 'Your account is currently inactive. Contact the administrator.';
                } else {
                    // Prevent session fixation by regenerating session ID
                    session_regenerate_id(true);
                    $_SESSION['user_id']    = (int)$user['id'];
                    $_SESSION['user_name']  = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role']  = $user['role'];

                    setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                    redirectToRoleDashboard($user['role']);
                }
            } else {
                $error = 'Invalid email address or password.';
            }
        }
    }
}

$pageTitle = 'Portal Login';
$useSidebar = false;
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="auth-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="<?= e(BASE_URL) ?>/assets/images/logo.svg" alt="Logo" width="48" height="48" class="mb-2">
                    <h3 class="fw-bold mb-1">Portal Login</h3>
                    <p class="text-muted small">Sign in as Citizen, Police Officer, or Administrator</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($emailValue) ?>" placeholder="name@example.com" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Enter password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Sign In</button>
                </form>

                <div class="text-center mt-3">
                    <span class="small text-muted">New citizen?</span>
                    <a href="<?= e(BASE_URL) ?>/register.php" class="small fw-semibold">Create an account</a>
                </div>

                <hr class="my-4">
                <div class="bg-light p-3 rounded border small">
                    <div class="fw-bold mb-1">Demo Test Credentials:</div>
                    <div><strong>Admin:</strong> admin@crimereport.gov / Admin@123</div>
                    <div><strong>Officer:</strong> officer1@crimereport.gov / Officer@123</div>
                    <div><strong>Citizen:</strong> citizen1@example.com / Citizen@123</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
