<?php
/**
 * RetailHub - Customer Registration
 */
require_once __DIR__ . '/includes/init.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'index.php');
}

$pageTitle = 'Create Account';
$errors = [];
$old = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('register.php');

    $name            = trim($_POST['name'] ?? '');
    $email           = trim(strtolower($_POST['email'] ?? ''));
    $phone           = trim($_POST['phone'] ?? '');
    $address         = trim($_POST['address'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $old = compact('name', 'email', 'phone', 'address');

    // Server-side validation
    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Full name must be between 2 and 100 characters.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($phone === '' || !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors['phone'] = 'Please enter a valid phone number (7–20 digits/characters).';
    }

    if ($address === '' || mb_strlen($address) < 8) {
        $errors['address'] = 'Please enter your complete delivery address (at least 8 characters).';
    }

    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Check duplicate email
    if (empty($errors['email'])) {
        $checkStmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            $errors['email'] = 'An account with this email address already exists.';
        }
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $insertStmt = $pdo->prepare(
            "INSERT INTO users (name, email, password, phone, address, role)
             VALUES (?, ?, ?, ?, ?, 'customer')"
        );
        $insertStmt->execute([$name, $email, $hashedPassword, $phone, $address]);

        setFlash('success', 'Your RetailHub account has been created! Please sign in.');
        redirect('login.php');
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="rh-card p-4 p-lg-5 shadow-sm">
                    <div class="text-center mb-4">
                        <span class="rh-category-icon mx-auto mb-2"><i class="bi bi-person-plus"></i></span>
                        <h1 class="h3 fw-bold text-navy mb-1">Create Customer Account</h1>
                        <p class="text-muted small mb-0">Register to save wishlists, manage your cart, and order with Cash on Delivery.</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger small">
                            <strong>Please fix the highlighted fields below.</strong>
                        </div>
                    <?php endif; ?>

                    <form action="<?= e(url('register.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="regName" class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" id="regName" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($old['name']) ?>" placeholder="e.g., Tanvir Ahmed" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="regEmail" class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                                <input type="email" id="regEmail" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($old['email']) ?>" placeholder="you@example.com" required>
                                <?php if (isset($errors['email'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="regPhone" class="form-label fw-semibold small">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" id="regPhone" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($old['phone']) ?>" placeholder="017XX-XXXXXX" required>
                                <?php if (isset($errors['phone'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="regAddress" class="form-label fw-semibold small">Delivery Address <span class="text-danger">*</span></label>
                            <textarea id="regAddress" name="address" rows="2" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" placeholder="House, Road, Area, City" required><?= e($old['address']) ?></textarea>
                            <?php if (isset($errors['address'])): ?>
                                <div class="invalid-feedback"><?= e($errors['address']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="regPassword" class="form-label fw-semibold small">Password <span class="text-danger">*</span></label>
                                <input type="password" id="regPassword" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" placeholder="Minimum 6 characters" required>
                                <?php if (isset($errors['password'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="regConfirmPassword" class="form-label fw-semibold small">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" id="regConfirmPassword" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" placeholder="Repeat password" required>
                                <?php if (isset($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-accent btn-lg rounded-pill">
                                <i class="bi bi-check-circle me-2"></i>Create Account
                            </button>
                        </div>

                        <p class="text-center small text-muted mb-0">
                            Already have an account?
                            <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-navy text-decoration-none">Sign In here</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
