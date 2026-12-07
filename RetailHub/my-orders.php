<?php
/**
 * RetailHub - Customer Order History
 */
require_once __DIR__ . '/includes/init.php';
requireCustomer();

$pageTitle = 'My Orders';
$userId    = currentUserId();

$statusFilter = $_GET['status'] ?? 'all';
$validStatuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = 'all';
}

$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where  = ['o.user_id = ?'];
$params = [$userId];

if ($statusFilter !== 'all') {
    $where[]  = 'o.order_status = ?';
    $params[] = $statusFilter;
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE {$whereSql}");
$countStmt->execute($params);
$totalOrders = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalOrders / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$ordersSql = "SELECT o.*,
                     (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.order_id) AS item_count
              FROM orders o
              WHERE {$whereSql}
              ORDER BY o.order_date DESC, o.order_id DESC
              LIMIT ? OFFSET ?";
$ordersStmt = $pdo->prepare($ordersSql);
$idx = 1;
foreach ($params as $val) {
    $ordersStmt->bindValue($idx++, $val);
}
$ordersStmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$ordersStmt->bindValue($idx, $offset, PDO::PARAM_INT);
$ordersStmt->execute();
$orders = $ordersStmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="bg-white border-bottom py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(url('profile.php')) ?>" class="text-decoration-none">Profile</a></li>
                    <li class="breadcrumb-item active" aria-current="page">My Orders</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-navy mb-0">My Order History (<?= $totalOrders ?>)</h1>
        </div>
        <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent btn-sm rounded-pill px-4 align-self-start">
            <i class="bi bi-bag me-1"></i> Shop More
        </a>
    </div>
</section>

<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Status Filter Tabs -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php
            $tabs = ['all' => 'All Orders', 'Pending' => 'Pending', 'Processing' => 'Processing', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled'];
            foreach ($tabs as $key => $label):
                $active = $statusFilter === $key;
                $tabUrl = $key === 'all' ? url('my-orders.php') : url('my-orders.php?status=' . urlencode($key));
            ?>
                <a href="<?= e($tabUrl) ?>" class="btn btn-sm rounded-pill px-3 <?= $active ? 'btn-navy' : 'btn-outline-navy' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($orders)): ?>
            <div class="rh-card p-5 text-center mx-auto" style="max-width: 560px;">
                <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-box-seam"></i></div>
                <h2 class="h4 fw-bold text-navy mb-2">No Orders Found</h2>
                <p class="text-muted small mb-4">
                    <?= $statusFilter === 'all' ? "You haven't placed any orders yet." : 'No orders currently have the "' . e($statusFilter) . '" status.' ?>
                </p>
                <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent rounded-pill px-4">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="rh-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Order ID</th>
                                <th>Order Date</th>
                                <th>Items</th>
                                <th>Payment</th>
                                <th>Total (BDT)</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-navy">#<?= (int) $ord['order_id'] ?></td>
                                    <td class="small text-muted"><?= e(date('M d, Y h:i A', strtotime($ord['order_date']))) ?></td>
                                    <td class="small"><?= (int) $ord['item_count'] ?> unit<?= (int) $ord['item_count'] === 1 ? '' : 's' ?></td>
                                    <td class="small">
                                        <div><?= e($ord['payment_method']) ?></div>
                                        <span class="text-muted" style="font-size: 12px;"><?= e($ord['payment_status']) ?></span>
                                    </td>
                                    <td class="fw-bold text-navy"><?= e(formatBDT($ord['total_amount'], true)) ?></td>
                                    <td>
                                        <span class="badge <?= e(getOrderStatusBadge($ord['order_status'])) ?> rounded-pill px-3 py-1">
                                            <?= e($ord['order_status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="<?= e(url('order-details.php?id=' . (int) $ord['order_id'])) ?>" class="btn btn-sm btn-outline-navy rounded-pill px-3">
                                            View Details <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Order history pagination" class="mt-4">
                    <ul class="pagination pagination-sm justify-content-center">
                        <?php for ($p = 1; $p <= $totalPages; $p++):
                            $pUrl = url('my-orders.php?' . http_build_query(array_filter([
                                'status' => $statusFilter !== 'all' ? $statusFilter : null,
                                'page'   => $p,
                            ])));
                        ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($pUrl) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
