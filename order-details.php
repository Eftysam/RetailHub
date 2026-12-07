<?php
/**
 * RetailHub - Customer Order Details (Strict Ownership Verified)
 */
require_once __DIR__ . '/includes/init.php';
requireCustomer();

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$userId  = currentUserId();
$order   = null;

if ($orderId > 0) {
    // Enforce customer ownership directly in query
    $ordStmt = $pdo->prepare(
        'SELECT * FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1'
    );
    $ordStmt->execute([$orderId, $userId]);
    $order = $ordStmt->fetch();
}

$pageTitle  = $order ? ('Order #' . (int) $order['order_id']) : 'Order Not Found';
$orderItems = [];

if ($order) {
    $itemsStmt = $pdo->prepare(
        'SELECT oi.*, p.image, p.status AS product_status
         FROM order_items oi
         LEFT JOIN products p ON p.product_id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC'
    );
    $itemsStmt->execute([$orderId]);
    $orderItems = $itemsStmt->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>

<section class="bg-white border-bottom py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(url('my-orders.php')) ?>" class="text-decoration-none">My Orders</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Order Details</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-navy mb-0">
                <?= $order ? 'Order #' . (int) $order['order_id'] : 'Order Not Found' ?>
            </h1>
        </div>
        <a href="<?= e(url('my-orders.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3 align-self-start">
            <i class="bi bi-arrow-left me-1"></i> Back to My Orders
        </a>
    </div>
</section>

<section class="py-4 py-lg-5">
    <div class="container">
        <?php if (!$order): ?>
            <div class="rh-card p-5 text-center mx-auto" style="max-width: 560px;">
                <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-shield-exclamation"></i></div>
                <h2 class="h4 fw-bold text-navy mb-2">Order Not Found</h2>
                <p class="text-muted small mb-4">We could not find this order in your account.</p>
                <a href="<?= e(url('my-orders.php')) ?>" class="btn btn-navy rounded-pill px-4">Go to My Orders</a>
            </div>
        <?php else:
            $status = $order['order_status'];
            $steps  = ['Pending', 'Processing', 'Completed'];
            $stepIdx = array_search($status, $steps, true);
        ?>
            <!-- Order Tracking Bar -->
            <div class="rh-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <span class="small text-muted d-block">Placed on <?= e(date('M d, Y h:i A', strtotime($order['order_date']))) ?></span>
                        <h2 class="h5 fw-bold text-navy mb-0">Order Tracking Status</h2>
                    </div>
                    <span class="badge <?= e(getOrderStatusBadge($status)) ?> rounded-pill px-3 py-2 fs-6">
                        <?= e($status) ?>
                    </span>
                </div>

                <?php if ($status === 'Cancelled'): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="bi bi-x-circle me-1"></i> This order was cancelled. No Cash on Delivery payment is due.
                    </div>
                <?php else: ?>
                    <div class="row g-2 text-center small">
                        <?php foreach ($steps as $i => $stepName):
                            $reached = ($stepIdx !== false && $i <= $stepIdx);
                        ?>
                            <div class="col-4">
                                <div class="p-2 rounded-3 border <?= $reached ? 'bg-navy text-white border-navy fw-semibold' : 'bg-light text-muted' ?>">
                                    <i class="bi <?= $reached ? 'bi-check-circle-fill text-accent' : 'bi-circle' ?> me-1"></i>
                                    <?= e($stepName) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="row g-4">
                <!-- Ordered Items -->
                <div class="col-lg-8">
                    <div class="rh-card overflow-hidden">
                        <div class="p-3 px-4 border-bottom bg-white">
                            <h2 class="h6 fw-bold text-navy mb-0">Ordered Items (<?= count($orderItems) ?>)</h2>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light small text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Product</th>
                                        <th class="text-end">Unit Price</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end pe-4">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?= e(productImageUrl($item['image'] ?? null)) ?>" alt="<?= e($item['product_name']) ?>" class="rounded border" style="width: 50px; height: 38px; object-fit: cover;">
                                                    <div>
                                                        <?php if (!empty($item['product_id']) && ($item['product_status'] ?? '') === 'active'): ?>
                                                            <a href="<?= e(url('product-details.php?id=' . (int) $item['product_id'])) ?>" class="fw-semibold text-navy text-decoration-none">
                                                                <?= e($item['product_name']) ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="fw-semibold text-navy"><?= e($item['product_name']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end"><?= e(formatBDT($item['unit_price'], true)) ?></td>
                                            <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                            <td class="text-end pe-4 fw-bold text-navy"><?= e(formatBDT($item['subtotal'], true)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3" class="text-end text-navy">Grand Total (BDT):</th>
                                        <th class="text-end pe-4 fs-5 text-accent"><?= e(formatBDT($order['total_amount'], true)) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Delivery & Payment Info -->
                <div class="col-lg-4">
                    <div class="rh-card p-4">
                        <h2 class="h6 fw-bold text-navy mb-3 pb-2 border-bottom">Delivery &amp; Payment Details</h2>
                        <div class="small mb-3">
                            <div class="text-muted">Recipient Name</div>
                            <div class="fw-semibold text-navy"><?= e($order['customer_name']) ?></div>
                        </div>
                        <div class="small mb-3">
                            <div class="text-muted">Phone Number</div>
                            <div class="fw-semibold text-navy"><?= e($order['phone']) ?></div>
                        </div>
                        <div class="small mb-3">
                            <div class="text-muted">Delivery Address</div>
                            <div class="fw-semibold text-navy"><?= nl2br(e($order['delivery_address'])) ?></div>
                        </div>
                        <div class="small mb-3">
                            <div class="text-muted">Payment Method</div>
                            <div class="fw-semibold text-navy"><?= e($order['payment_method']) ?></div>
                        </div>
                        <div class="small mb-0">
                            <div class="text-muted">Payment Status</div>
                            <span class="badge bg-light text-navy border"><?= e($order['payment_status']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
