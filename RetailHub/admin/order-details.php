<?php
/**
 * RetailHub - Admin Order Details & Safe Status Transition
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($orderId <= 0) {
    setFlash('danger', 'Invalid order ID.');
    redirect('admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    requireValidCsrf('admin/order-details.php?id=' . $orderId);
    $newStatus = trim($_POST['order_status'] ?? '');
    $res = updateOrderStatusSafely($pdo, $orderId, $newStatus);
    setFlash($res['ok'] ? 'success' : 'danger', $res['message']);
    redirect('admin/order-details.php?id=' . $orderId);
}

$ordStmt = $pdo->prepare(
    'SELECT o.*, u.name AS account_name, u.email AS account_email
     FROM orders o
     INNER JOIN users u ON u.user_id = o.user_id
     WHERE o.order_id = ?
     LIMIT 1'
);
$ordStmt->execute([$orderId]);
$order = $ordStmt->fetch();

if (!$order) {
    setFlash('danger', 'Order not found.');
    redirect('admin/orders.php');
}

$itemsStmt = $pdo->prepare(
    'SELECT oi.*, p.image, p.stock_quantity AS current_stock
     FROM order_items oi
     LEFT JOIN products p ON p.product_id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.order_item_id ASC'
);
$itemsStmt->execute([$orderId]);
$orderItems = $itemsStmt->fetchAll();

$pageTitle = 'Order #' . (int) $order['order_id'];
$currStatus = $order['order_status'];
$nextOptions = match ($currStatus) {
    'Pending'    => ['Processing', 'Completed', 'Cancelled'],
    'Processing' => ['Completed', 'Cancelled'],
    default      => [],
};

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Back to Orders
    </a>
    <span class="badge <?= e(getOrderStatusBadge($currStatus)) ?> rounded-pill px-3 py-2">
        Status: <?= e($currStatus) ?>
    </span>
</div>

<div class="row g-4">
    <!-- Order Items -->
    <div class="col-lg-8">
        <div class="rh-table-card">
            <div class="p-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold text-navy mb-0">Order #<?= (int) $order['order_id'] ?> Items</h2>
                    <small class="text-muted">Placed on <?= e(date('M d, Y h:i A', strtotime($order['order_date']))) ?></small>
                </div>
                <span class="badge bg-light text-navy border">
                    Stock: <?= (int) $order['stock_deducted'] === 1 ? 'Deducted' : 'Not Deducted / Restored' ?>
                </span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Product (Snapshot)</th>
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
                                        <img src="<?= e(productImageUrl($item['image'] ?? null)) ?>" alt="<?= e($item['product_name']) ?>" class="rounded border" style="width: 48px; height: 36px; object-fit: cover;">
                                        <div>
                                            <div class="fw-semibold text-navy"><?= e($item['product_name']) ?></div>
                                            <?php if ($item['current_stock'] !== null): ?>
                                                <small class="text-muted">Current live stock: <?= (int) $item['current_stock'] ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">Historical item snapshot</small>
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
                            <th colspan="3" class="text-end text-navy">Total Amount (COD):</th>
                            <th class="text-end pe-4 fs-5 text-accent"><?= e(formatBDT($order['total_amount'], true)) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Status Update & Customer Delivery Info -->
    <div class="col-lg-4">
        <div class="rh-table-card p-4 mb-4">
            <h2 class="h6 fw-bold text-navy mb-3 pb-2 border-bottom">Update Order Status</h2>

            <?php if (empty($nextOptions)): ?>
                <div class="alert alert-light border small mb-0">
                    Order is <strong><?= e($currStatus) ?></strong> (final state). No further transitions are permitted.
                </div>
            <?php else: ?>
                <form action="<?= e(url('admin/order-details.php?id=' . (int) $order['order_id'])) ?>" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_status">

                    <div class="mb-3">
                        <label for="statusSelect" class="form-label small fw-semibold">Next Status</label>
                        <select id="statusSelect" name="order_status" class="form-select">
                            <?php foreach ($nextOptions as $opt): ?>
                                <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">
                            Completed marks payment Paid and counts toward sales. Cancelled restores deducted stock once.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent w-100 rounded-pill" data-confirm="Confirm updating order #<?= (int) $order['order_id'] ?> status?">
                        Update Order Status
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="rh-table-card p-4">
            <h2 class="h6 fw-bold text-navy mb-3 pb-2 border-bottom">Customer &amp; Delivery Details</h2>
            <div class="small mb-2">
                <span class="text-muted d-block">Recipient Name</span>
                <strong class="text-navy"><?= e($order['customer_name']) ?></strong>
            </div>
            <div class="small mb-2">
                <span class="text-muted d-block">Account Email</span>
                <span><?= e($order['account_email']) ?></span>
            </div>
            <div class="small mb-2">
                <span class="text-muted d-block">Phone</span>
                <span><?= e($order['phone']) ?></span>
            </div>
            <div class="small mb-2">
                <span class="text-muted d-block">Delivery Address</span>
                <span><?= nl2br(e($order['delivery_address'])) ?></span>
            </div>
            <div class="small mb-0">
                <span class="text-muted d-block">Payment</span>
                <span><?= e($order['payment_method']) ?> (<?= e($order['payment_status']) ?>)</span>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
