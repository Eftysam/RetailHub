<?php
/**
 * RetailHub - Unified Login (Customer & Admin)
 */
require_once __DIR__ . '/includes/init.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'index.php');
}

$pageTitle = 'Sign In';
$errorMsg  = '';
$emailOld  = '';

$rateStatus = getLoginRateLimitStatus();
if ($rateStatus['locked']) {
    $waitMins = (int) ceil($rateStatus['remaining_seconds'] / 60);
    $errorMsg = "Too many failed login attempts. Please wait {$waitMins} minute(s) before trying again.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('login.php');

    $emailCheck = validateEmailAddress($_POST['email'] ?? '');
    $email      = $emailCheck['value'];
    $password   = $_POST['password'] ?? '';
    $emailOld   = $email;

    if ($rateStatus['locked']) {
        $waitMins = (int) ceil($rateStatus['remaining_seconds'] / 60);
        $errorMsg = "Too many failed login attempts. Please wait {$waitMins} minute(s) before trying again.";
    } elseif ($email === '' || $password === '') {
        $errorMsg = 'Please enter both your email address and password.';
    } elseif (!$emailCheck['ok']) {
        $errorMsg = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            clearLoginRateLimit();
            loginUser($user); // Regenerates session ID and records last_activity
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');

            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            }
            redirect('index.php');
        } else {
            $attempt = recordFailedLoginAttempt();
            if ($attempt['locked']) {
                $waitMins = (int) ceil($attempt['remaining_seconds'] / 60);
                $errorMsg = "Too many failed login attempts. Please wait {$waitMins} minute(s) before trying again.";
            } else {
                $errorMsg = 'Invalid email address or password. Please check your credentials and try again.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="rh-card p-4 p-lg-5 shadow-sm">
                    <div class="text-center mb-4">
                        <span class="rh-category-icon mx-auto mb-2"><i class="bi bi-shield-lock"></i></span>
                        <h1 class="h3 fw-bold text-navy mb-1">Welcome Back</h1>
                        <p class="text-muted small mb-0">Sign in to your RetailHub Customer or Admin account.</p>
                    </div>

                    <?php if ($errorMsg !== ''): ?>
                        <div class="alert alert-danger small">
                            <i class="bi bi-exclamation-circle me-1"></i><?= e($errorMsg) ?>
                        </div>
                    <?php endif; ?>

                    <form action="<?= e(url('login.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="loginEmail" class="form-label fw-semibold small">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($emailOld) ?>" placeholder="you@example.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="loginPassword" class="form-label fw-semibold small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-key text-muted"></i></span>
                                <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter your password" required>
                            </div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-navy btn-lg rounded-pill">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                            </button>
                        </div>

                        <p class="text-center small text-muted mb-0">
                            New to RetailHub?
                            <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-accent text-decoration-none">Create Customer Account</a>
                        </p>
                    </form>

                    <!-- Demo Credentials Helper for Evaluation -->
                    <div class="mt-4 pt-3 border-top">
                        <div class="small fw-semibold text-navy mb-2">
                            <i class="bi bi-info-circle text-accent me-1"></i> Demo Login Credentials
                        </div>
                        <div class="bg-light rounded-3 p-2 small text-muted">
                            <div><strong>Customer:</strong> <code>customer@retailhub.com</code> / <code>Customer@123</code></div>
                            <div><strong>Admin:</strong> <code>admin@retailhub.com</code> / <code>Admin@123</code></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
