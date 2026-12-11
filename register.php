<?php
/**
 * Citizen Registration Page
 */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToRoleDashboard($_SESSION['user_role']);
}

$errors = [];
$formData = [
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
    'address'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $formData['full_name'] = trim($_POST['full_name'] ?? '');
        $formData['email']     = trim($_POST['email'] ?? '');
        $formData['phone']     = trim($_POST['phone'] ?? '');
        $formData['address']   = trim($_POST['address'] ?? '');
        $password              = $_POST['password'] ?? '';
        $confirmPassword       = $_POST['confirm_password'] ?? '';

        if ($formData['full_name'] === '' || strlen($formData['full_name']) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($formData['phone']) < 8) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $pdo = getDBConnection();

            // Ensure email is unique
            $check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $check->execute([':email' => $formData['email']]);

            if ($check->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, phone, address, password_hash, role, status)
                     VALUES (:full_name, :email, :phone, :address, :password_hash, 'citizen', 'active')"
                );
                $stmt->execute([
                    ':full_name'     => $formData['full_name'],
                    ':email'         => $formData['email'],
                    ':phone'         => $formData['phone'],
                    ':address'       => $formData['address'],
                    ':password_hash' => $hash,
                ]);

                setFlash('success', 'Registration successful! You can now log in with your credentials.');
                redirect(BASE_URL . '/login.php');
            }
        }
    }
}

$pageTitle = 'Citizen Registration';
$useSidebar = false;
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="auth-card p-4 p-md-5">
                <h3 class="fw-bold mb-1">Citizen Registration</h3>
                <p class="text-muted small mb-4">Create an account to file and track crime complaints securely.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="registerForm">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= e($formData['full_name']) ?>" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($formData['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone"
                                   value="<?= e($formData['phone']) ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label fw-semibold">Residential Address</label>
                        <input type="text" class="form-control" id="address" name="address"
                               value="<?= e($formData['address']) ?>" required>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Create Citizen Account</button>
                </form>

                <div class="text-center mt-3">
                    <span class="small text-muted">Already registered?</span>
                    <a href="<?= e(BASE_URL) ?>/login.php" class="small fw-semibold">Login here</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
