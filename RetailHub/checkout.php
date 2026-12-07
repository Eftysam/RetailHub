<?php
/**
 * RetailHub - Cash on Delivery Checkout (Transactional Stock Deduction)
 */
require_once __DIR__ . '/includes/init.php';
requireCustomer();

$pageTitle = 'Checkout';
$userId    = currentUserId();

// 1. Order Confirmation Receipt View (when redirected after placing order)
$placedOrderId = filter_input(INPUT_GET, 'placed', FILTER_VALIDATE_INT) ?: 0;
if ($placedOrderId > 0) {
    $ordStmt = $pdo->prepare(
        'SELECT * FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1'
    );
    $ordStmt->execute([$placedOrderId, $userId]);
    $placedOrder = $ordStmt->fetch();

    if ($placedOrder) {
        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY order_item_id ASC');
        $itemsStmt->execute([$placedOrderId]);
        $placedItems = $itemsStmt->fetchAll();

        $pageTitle = 'Order Confirmed #' . $placedOrderId;
        require __DIR__ . '/includes/header.php';
        ?>
        <section class="py-5">
            <div class="container">
                <div class="rh-card p-4 p-lg-5 mx-auto shadow-sm" style="max-width: 760px;">
                    <div class="text-center mb-4">
                        <div class="rh-category-icon mx-auto mb-3 bg-success-subtle text-success">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 mb-2">
                            Order Placed Successfully
                        </span>
                        <h1 class="h3 fw-bold text-navy mb-1">Thank You, <?= e($placedOrder['customer_name']) ?>!</h1>
                        <p class="text-muted small mb-0">
                            Your order <strong>#<?= (int) $placedOrder['order_id'] ?></strong> has been received and will be paid via <strong>Cash on Delivery</strong>.
                        </p>
                    </div>

                    <div class="row g-3 bg-light rounded-3 p-3 mb-4 small">
                        <div class="col-md-6">
                            <div class="text-muted">Delivery Phone</div>
                            <div class="fw-semibold text-navy"><?= e($placedOrder['phone']) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Order Status</div>
                            <span class="badge <?= e(getOrderStatusBadge($placedOrder['order_status'])) ?> rounded-pill">
                                <?= e($placedOrder['order_status']) ?>
                            </span>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">Delivery Address</div>
                            <div class="fw-semibold text-navy"><?= e($placedOrder['delivery_address']) ?></div>
                        </div>
                    </div>

                    <h2 class="h6 fw-bold text-navy mb-3">Ordered Items</h2>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($placedItems as $pi): ?>
                                    <tr>
                                        <td class="fw-medium"><?= e($pi['product_name']) ?></td>
                                        <td class="text-end"><?= e(formatBDT($pi['unit_price'])) ?></td>
                                        <td class="text-center"><?= (int) $pi['quantity'] ?></td>
                                        <td class="text-end fw-semibold"><?= e(formatBDT($pi['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="border-top">
                                <tr>
                                    <th colspan="3" class="text-end text-navy">Grand Total (COD):</th>
                                    <th class="text-end text-accent fs-5"><?= e(formatBDT($placedOrder['total_amount'], true)) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="<?= e(url('shop.php')) ?>" class="btn btn-navy rounded-pill px-4">Continue Shopping</a>
                        <?php if (is_file(ROOT_PATH . '/my-orders.php')): ?>
                            <a href="<?= e(url('my-orders.php')) ?>" class="btn btn-accent rounded-pill px-4">View My Orders</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
        require __DIR__ . '/includes/footer.php';
        exit;
    }
}

// 2. Normal Checkout Flow
$cartItems = getCustomerCartItems($pdo, $userId);
if (empty($cartItems)) {
    setFlash('warning', 'Your shopping cart is empty. Add products before checking out.');
    redirect('cart.php');
}

$subtotal = 0.0;
foreach ($cartItems as $item) {
    if ($item['status'] !== 'active' || (int) $item['stock_quantity'] <= 0 || (int) $item['quantity'] > (int) $item['stock_quantity']) {
        setFlash('warning', 'Please resolve unavailable or over-stock items in your cart before checkout.');
        redirect('cart.php');
    }
    $subtotal += (float) $item['subtotal'];
}

// Load customer profile defaults
$userStmt = $pdo->prepare('SELECT name, phone, address FROM users WHERE user_id = ? LIMIT 1');
$userStmt->execute([$userId]);
$customer = $userStmt->fetch();

$errors = [];
$form = [
    'customer_name'    => $customer['name'] ?? currentUserName(),
    'phone'            => $customer['phone'] ?? '',
    'delivery_address' => $customer['address'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('checkout.php');

    $form['customer_name']    = trim($_POST['customer_name'] ?? '');
    $form['phone']            = trim($_POST['phone'] ?? '');
    $form['delivery_address'] = trim($_POST['delivery_address'] ?? '');

    if ($form['customer_name'] === '' || mb_strlen($form['customer_name']) < 2 || mb_strlen($form['customer_name']) > 100) {
        $errors['customer_name'] = 'Recipient name must be between 2 and 100 characters.';
    }

    if ($form['phone'] === '' || !preg_match('/^[0-9+\-\s()]{7,20}$/', $form['phone'])) {
        $errors['phone'] = 'Please enter a valid contact phone number.';
    }

    if ($form['delivery_address'] === '' || mb_strlen($form['delivery_address']) < 8) {
        $errors['delivery_address'] = 'Please enter a complete delivery address (at least 8 characters).';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Re-read & lock cart items + product stock inside transaction
            $lockStmt = $pdo->prepare(
                'SELECT ci.cart_item_id, ci.product_id, ci.quantity,
                        p.product_name, p.price, p.stock_quantity, p.status
                 FROM cart ct
                 INNER JOIN cart_items ci ON ci.cart_id = ct.cart_id
                 INNER JOIN products p ON p.product_id = ci.product_id
                 WHERE ct.user_id = ?
                 FOR UPDATE'
            );
            $lockStmt->execute([$userId]);
            $lockedItems = $lockStmt->fetchAll();

            if (empty($lockedItems)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $serverTotal = 0.0;
            $preparedLines = [];

            foreach ($lockedItems as $line) {
                $qty   = (int) $line['quantity'];
                $stock = (int) $line['stock_quantity'];
                $price = (float) $line['price'];

                if ($line['status'] !== 'active') {
                    throw new RuntimeException('"' . $line['product_name'] . '" is no longer available.');
                }
                if ($qty <= 0 || $stock < $qty) {
                    throw new RuntimeException(
                        'Insufficient stock for "' . $line['product_name'] . '". Available: ' . $stock . ' unit(s).'
                    );
                }

                $lineSubtotal = round($price * $qty, 2);
                $serverTotal  = round($serverTotal + $lineSubtotal, 2);

                $preparedLines[] = [
                    'product_id'   => (int) $line['product_id'],
                    'product_name' => $line['product_name'],
                    'unit_price'   => $price,
                    'quantity'     => $qty,
                    'subtotal'     => $lineSubtotal,
                ];
            }

            // Create order with Cash on Delivery and stock_deducted = 1
            $ordIns = $pdo->prepare(
                "INSERT INTO orders
                    (user_id, customer_name, total_amount, delivery_address, phone, payment_method, payment_status, order_status, stock_deducted)
                 VALUES
                    (?, ?, ?, ?, ?, 'Cash on Delivery', 'Pending', 'Pending', 1)"
            );
            $ordIns->execute([
                $userId,
                $form['customer_name'],
                $serverTotal,
                $form['delivery_address'],
                $form['phone'],
            ]);
            $newOrderId = (int) $pdo->lastInsertId();

            // Insert order_items snapshots & deduct stock atomically
            $itemIns = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stockUpd = $pdo->prepare(
                'UPDATE products
                 SET stock_quantity = stock_quantity - ?
                 WHERE product_id = ? AND stock_quantity >= ?'
            );

            foreach ($preparedLines as $pl) {
                $itemIns->execute([
                    $newOrderId,
                    $pl['product_id'],
                    $pl['product_name'],
                    $pl['unit_price'],
                    $pl['quantity'],
                    $pl['subtotal'],
                ]);

                $stockUpd->execute([
                    $pl['quantity'],
                    $pl['product_id'],
                    $pl['quantity'],
                ]);

                if ($stockUpd->rowCount() !== 1) {
                    throw new RuntimeException('Stock deduction conflict for "' . $pl['product_name'] . '".');
                }
            }

            // Clear customer cart items only after order & stock updates succeed
            $clearCart = $pdo->prepare(
                'DELETE ci FROM cart_items ci
                 INNER JOIN cart ct ON ct.cart_id = ci.cart_id
                 WHERE ct.user_id = ?'
            );
            $clearCart->execute([$userId]);

            $pdo->commit();

            setFlash('success', 'Order #' . $newOrderId . ' placed successfully via Cash on Delivery!');
            if (is_file(ROOT_PATH . '/order-details.php')) {
                redirect('order-details.php?id=' . $newOrderId);
            }
            redirect('checkout.php?placed=' . $newOrderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['transaction'] = $e->getMessage();
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('cart.php')) ?>" class="text-decoration-none">Cart</a></li>
                <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-navy mb-0">Checkout — Cash on Delivery</h1>
    </div>
</section>

<section class="py-4 py-lg-5">
    <div class="container">
        <?php if (!empty($errors['transaction'])): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-octagon me-1"></i>
                <strong>Order Could Not Be Placed:</strong> <?= e($errors['transaction']) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Delivery Details Form -->
            <div class="col-lg-7">
                <div class="rh-card p-4 p-lg-5">
                    <h2 class="h5 fw-bold text-navy mb-1">Delivery &amp; Contact Information</h2>
                    <p class="text-muted small mb-4">Confirm your recipient details for Cash on Delivery.</p>

                    <form action="<?= e(url('checkout.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="chkName" class="form-label fw-semibold small">Customer / Recipient Name <span class="text-danger">*</span></label>
                            <input type="text" id="chkName" name="customer_name" class="form-control <?= isset($errors['customer_name']) ? 'is-invalid' : '' ?>" value="<?= e($form['customer_name']) ?>" required>
                            <?php if (isset($errors['customer_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['customer_name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="chkPhone" class="form-label fw-semibold small">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" id="chkPhone" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($form['phone']) ?>" placeholder="017XX-XXXXXX" required>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="chkAddress" class="form-label fw-semibold small">Delivery Address <span class="text-danger">*</span></label>
                            <textarea id="chkAddress" name="delivery_address" rows="3" class="form-control <?= isset($errors['delivery_address']) ? 'is-invalid' : '' ?>" placeholder="House, Road, Block, Area, City" required><?= e($form['delivery_address']) ?></textarea>
                            <?php if (isset($errors['delivery_address'])): ?>
                                <div class="invalid-feedback"><?= e($errors['delivery_address']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Payment Method</label>
                            <div class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="rh-category-icon mb-0" style="width:40px;height:40px;font-size:1.1rem;">
                                        <i class="bi bi-cash-coin"></i>
                                    </span>
                                    <div>
                                        <div class="fw-bold text-navy small">Cash on Delivery (COD)</div>
                                        <div class="text-muted" style="font-size: 12px;">Pay in Bangladeshi Taka (৳ BDT) when your order arrives.</div>
                                    </div>
                                </div>
                                <span class="badge bg-navy rounded-pill">Selected</span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-accent btn-lg rounded-pill px-4 flex-grow-1">
                                <i class="bi bi-check2-circle me-2"></i>Confirm Order (<?= e(formatBDT($subtotal, true)) ?>)
                            </button>
                            <a href="<?= e(url('cart.php')) ?>" class="btn btn-outline-navy btn-lg rounded-pill px-4">
                                Edit Cart
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="col-lg-5">
                <div class="rh-card p-4">
                    <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Order Summary (<?= count($cartItems) ?> items)</h2>

                    <div class="d-flex flex-column gap-3 mb-3">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="d-flex justify-content-between align-items-center gap-2 small">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <img src="<?= e(productImageUrl($item['image'])) ?>" alt="<?= e($item['product_name']) ?>" class="rounded border" style="width: 46px; height: 36px; object-fit: cover;">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-navy text-truncate"><?= e($item['product_name']) ?></div>
                                        <div class="text-muted"><?= e(formatBDT($item['price'])) ?> &times; <?= (int) $item['quantity'] ?></div>
                                    </div>
                                </div>
                                <span class="fw-bold text-navy text-nowrap"><?= e(formatBDT($item['subtotal'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold text-navy"><?= e(formatBDT($subtotal, true)) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-3">
                        <span class="text-muted">Delivery Fee</span>
                        <span class="text-success fw-semibold">Free</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <span class="fw-bold text-navy">Total Payable (COD)</span>
                        <span class="fs-4 fw-bold text-accent"><?= e(formatBDT($subtotal, true)) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
