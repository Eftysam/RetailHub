<?php
/**
 * RetailHub - Customer Profile Management
 */
require_once __DIR__ . '/includes/init.php';
requireCustomer();

$pageTitle = 'My Profile';
$userId    = currentUserId();

// Fetch fresh customer details from DB
$stmt = $pdo->prepare(
    'SELECT user_id, name, email, phone, address, created_at
     FROM users
     WHERE user_id = ?
     LIMIT 1'
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    logoutUser();
    redirect('login.php');
}

$profileErrors  = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name    = trim($_POST['name'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $profileErrors['name'] = 'Full name must be between 2 and 100 characters.';
        }

        if ($phone === '' || !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $profileErrors['phone'] = 'Please enter a valid phone number.';
        }

        if ($address === '' || mb_strlen($address) < 8) {
            $profileErrors['address'] = 'Please enter your complete delivery address (at least 8 characters).';
        }

        if (empty($profileErrors)) {
            $updateStmt = $pdo->prepare(
                'UPDATE users SET name = ?, phone = ?, address = ? WHERE user_id = ?'
            );
            $updateStmt->execute([$name, $phone, $address, $userId]);

            // Sync updated name in active session
            $_SESSION['user']['name'] = $name;

            setFlash('success', 'Your profile information has been updated.');
            redirect('profile.php');
        }

        // Preserve user inputs on validation error
        $user['name']    = $name;
        $user['phone']   = $phone;
        $user['address'] = $address;
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Fetch current password hash for verification
        $pwStmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ? LIMIT 1');
        $pwStmt->execute([$userId]);
        $currentHash = (string) $pwStmt->fetchColumn();

        if ($currentPassword === '' || !password_verify($currentPassword, $currentHash)) {
            $passwordErrors['current_password'] = 'Current password is incorrect.';
        }

        if (strlen($newPassword) < 6) {
            $passwordErrors['new_password'] = 'New password must be at least 6 characters long.';
        }

        if ($newPassword !== $confirmPassword) {
            $passwordErrors['confirm_password'] = 'New passwords do not match.';
        }

        if (empty($passwordErrors)) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updPw   = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $updPw->execute([$newHash, $userId]);

            session_regenerate_id(true);
            setFlash('success', 'Your password has been changed successfully.');
            redirect('profile.php');
        }
    }
}

$ordersReady   = is_file(ROOT_PATH . '/my-orders.php');
$wishlistReady = is_file(ROOT_PATH . '/wishlist.php');
$cartReady     = is_file(ROOT_PATH . '/cart.php');

require __DIR__ . '/includes/header.php';
?>

<section class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">My Profile</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-navy mb-0">Customer Account &amp; Profile</h1>
    </div>
</section>

<section class="py-4 py-lg-5">
    <div class="container">
        <div class="row g-4">
            <!-- Account Overview Sidebar -->
            <div class="col-lg-4">
                <div class="rh-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rh-category-icon mb-0">
                            <i class="bi bi-person-check"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="h5 fw-bold text-navy mb-0 text-truncate"><?= e($user['name']) ?></h2>
                            <small class="text-muted text-break"><?= e($user['email']) ?></small>
                        </div>
                    </div>
                    <div class="small text-muted border-top pt-3">
                        <div class="mb-1"><strong class="text-navy">Account Role:</strong> Customer</div>
                        <div><strong class="text-navy">Member Since:</strong> <?= e(date('M d, Y', strtotime($user['created_at']))) ?></div>
                    </div>
                </div>

                <div class="rh-card p-3">
                    <div class="small fw-bold text-navy px-2 mb-2">Account Shortcuts</div>
                    <div class="list-group list-group-flush small">
                        <a href="<?= e(url('profile.php')) ?>" class="list-group-item list-group-item-action active bg-navy border-navy rounded-2 mb-1">
                            <i class="bi bi-person me-2"></i>Profile Settings
                        </a>
                        <?php if ($ordersReady): ?>
                            <a href="<?= e(url('my-orders.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-2">
                                <i class="bi bi-box-seam me-2"></i>My Orders
                            </a>
                        <?php endif; ?>
                        <?php if ($wishlistReady): ?>
                            <a href="<?= e(url('wishlist.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-2">
                                <i class="bi bi-heart me-2"></i>My Wishlist
                            </a>
                        <?php endif; ?>
                        <?php if ($cartReady): ?>
                            <a href="<?= e(url('cart.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-2">
                                <i class="bi bi-cart3 me-2"></i>Shopping Cart
                            </a>
                        <?php endif; ?>
                        <a href="<?= e(url('shop.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-2">
                            <i class="bi bi-shop me-2"></i>Continue Shopping
                        </a>
                        <a href="<?= e(url('logout.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-2 text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Forms -->
            <div class="col-lg-8">
                <!-- Profile Update Form -->
                <div class="rh-card p-4 mb-4">
                    <h2 class="h5 fw-bold text-navy mb-1">Personal &amp; Delivery Information</h2>
                    <p class="text-muted small mb-4">Keep your phone number and address accurate for smooth Cash on Delivery.</p>

                    <form action="<?= e(url('profile.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_profile">

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="profName" class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="profName" name="name" class="form-control <?= isset($profileErrors['name']) ? 'is-invalid' : '' ?>" value="<?= e($user['name']) ?>" required>
                                <?php if (isset($profileErrors['name'])): ?>
                                    <div class="invalid-feedback"><?= e($profileErrors['name']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="profEmail" class="form-label fw-semibold small">Email Address</label>
                                <input type="email" id="profEmail" class="form-control bg-light" value="<?= e($user['email']) ?>" readonly>
                                <div class="form-text">Login email cannot be changed directly.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="profPhone" class="form-label fw-semibold small">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" id="profPhone" name="phone" class="form-control <?= isset($profileErrors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($user['phone']) ?>" required>
                            <?php if (isset($profileErrors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($profileErrors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="profAddress" class="form-label fw-semibold small">Default Delivery Address <span class="text-danger">*</span></label>
                            <textarea id="profAddress" name="address" rows="3" class="form-control <?= isset($profileErrors['address']) ? 'is-invalid' : '' ?>" required><?= e($user['address']) ?></textarea>
                            <?php if (isset($profileErrors['address'])): ?>
                                <div class="invalid-feedback"><?= e($profileErrors['address']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-navy rounded-pill px-4">
                            <i class="bi bi-save me-2"></i>Save Profile Changes
                        </button>
                    </form>
                </div>

                <!-- Password Change Form -->
                <div class="rh-card p-4">
                    <h2 class="h5 fw-bold text-navy mb-1">Change Password</h2>
                    <p class="text-muted small mb-4">Verify your current password before setting a new one.</p>

                    <form action="<?= e(url('profile.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="change_password">

                        <div class="mb-3">
                            <label for="currPass" class="form-label fw-semibold small">Current Password <span class="text-danger">*</span></label>
                            <input type="password" id="currPass" name="current_password" class="form-control <?= isset($passwordErrors['current_password']) ? 'is-invalid' : '' ?>" required>
                            <?php if (isset($passwordErrors['current_password'])): ?>
                                <div class="invalid-feedback"><?= e($passwordErrors['current_password']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="newPass" class="form-label fw-semibold small">New Password <span class="text-danger">*</span></label>
                                <input type="password" id="newPass" name="new_password" class="form-control <?= isset($passwordErrors['new_password']) ? 'is-invalid' : '' ?>" placeholder="Minimum 6 characters" required>
                                <?php if (isset($passwordErrors['new_password'])): ?>
                                    <div class="invalid-feedback"><?= e($passwordErrors['new_password']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="confPass" class="form-label fw-semibold small">Confirm New Password <span class="text-danger">*</span></label>
                                <input type="password" id="confPass" name="confirm_password" class="form-control <?= isset($passwordErrors['confirm_password']) ? 'is-invalid' : '' ?>" required>
                                <?php if (isset($passwordErrors['confirm_password'])): ?>
                                    <div class="invalid-feedback"><?= e($passwordErrors['confirm_password']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-accent rounded-pill px-4">
                            <i class="bi bi-key me-2"></i>Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
