<?php
/**
 * RetailHub - Admin Order Management
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$pageTitle = 'Manage Orders';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    requireValidCsrf('admin/orders.php');

    $orderId   = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT) ?: 0;
    $newStatus = trim($_POST['order_status'] ?? '');

    $res = updateOrderStatusSafely($pdo, $orderId, $newStatus);
    setFlash($res['ok'] ? 'success' : 'danger', $res['message']);
    redirect('admin/orders.php');
}

// Search & Filters
$search   = trim($_GET['search'] ?? '');
$status   = $_GET['status'] ?? 'all';
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 12;

$where  = [];
$params = [];

if ($search !== '') {
    $cleanId = ltrim($search, '#');
    if (ctype_digit($cleanId)) {
        $where[]  = '(o.order_id = ? OR o.customer_name LIKE ? OR o.phone LIKE ? OR u.email LIKE ?)';
        $params[] = (int) $cleanId;
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    } else {
        $where[]  = '(o.customer_name LIKE ? OR o.phone LIKE ? OR u.email LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
}

if (in_array($status, ['Pending', 'Processing', 'Completed', 'Cancelled'], true)) {
    $where[]  = 'o.order_status = ?';
    $params[] = $status;
}

if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[]  = 'DATE(o.order_date) >= ?';
    $params[] = $dateFrom;
}

if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[]  = 'DATE(o.order_date) <= ?';
    $params[] = $dateTo;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM orders o
     INNER JOIN users u ON u.user_id = o.user_id
     {$whereSql}"
);
$countStmt->execute($params);
$totalOrders = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalOrders / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$listSql = "SELECT o.*, u.email AS customer_email
            FROM orders o
            INNER JOIN users u ON u.user_id = o.user_id
            {$whereSql}
            ORDER BY o.order_date DESC, o.order_id DESC
            LIMIT ? OFFSET ?";
$listStmt = $pdo->prepare($listSql);
$idx = 1;
foreach ($params as $val) {
    $listStmt->bindValue($idx++, $val);
}
$listStmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$listStmt->bindValue($idx, $offset, PDO::PARAM_INT);
$listStmt->execute();
$orders = $listStmt->fetchAll();

$buildOrdersUrl = static function (array $overrides = []) use ($search, $status, $dateFrom, $dateTo): string {
    $query = array_filter([
        'search'    => $overrides['search'] ?? $search,
        'status'    => $overrides['status'] ?? ($status !== 'all' ? $status : ''),
        'date_from' => $overrides['date_from'] ?? $dateFrom,
        'date_to'   => $overrides['date_to'] ?? $dateTo,
        'page'      => $overrides['page'] ?? '',
    ], static fn ($v) => $v !== '' && $v !== null);

    return url('admin/orders.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
};

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="rh-table-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold text-navy mb-0">Customer Orders (<?= $totalOrders ?>)</h2>
            <small class="text-muted">Manage Cash on Delivery orders. Cancelling a Pending/Processing order restores stock once.</small>
        </div>
    </div>

    <form action="<?= e(url('admin/orders.php')) ?>" method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="ordSearch" class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" id="ordSearch" name="search" class="form-control form-control-sm" placeholder="Order #ID, customer, phone, email..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-2">
            <label for="ordStatus" class="form-label small fw-semibold mb-1">Status</label>
            <select id="ordStatus" name="status" class="form-select form-select-sm">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <?php foreach (['Pending', 'Processing', 'Completed', 'Cancelled'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="dateFrom" class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" id="dateFrom" name="date_from" class="form-control form-control-sm" value="<?= e($dateFrom) ?>">
        </div>
        <div class="col-md-2">
            <label for="dateTo" class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" id="dateTo" name="date_to" class="form-control form-control-sm" value="<?= e($dateTo) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-navy btn-sm flex-grow-1 rounded-pill">Filter</button>
            <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Reset</a>
        </div>
    </form>
</div>

<div class="rh-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Order</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total (BDT)</th>
                    <th>Status</th>
                    <th>Update Status</th>
                    <th class="text-end pe-4">Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">No orders match the selected filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord):
                        $currStatus = $ord['order_status'];
                        $nextOptions = match ($currStatus) {
                            'Pending'    => ['Processing', 'Completed', 'Cancelled'],
                            'Processing' => ['Completed', 'Cancelled'],
                            default      => [],
                        };
                    ?>
                        <tr>
                            <td class="ps-4 fw-bold text-navy">#<?= (int) $ord['order_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($ord['customer_name']) ?></div>
                                <small class="text-muted"><?= e($ord['phone']) ?> &bull; <?= e($ord['customer_email']) ?></small>
                            </td>
                            <td class="small text-muted text-nowrap"><?= e(date('M d, Y h:i A', strtotime($ord['order_date']))) ?></td>
                            <td class="fw-bold text-navy text-nowrap"><?= e(formatBDT($ord['total_amount'], true)) ?></td>
                            <td>
                                <span class="badge <?= e(getOrderStatusBadge($currStatus)) ?> rounded-pill px-3 py-1">
                                    <?= e($currStatus) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (empty($nextOptions)): ?>
                                    <span class="small text-muted">Finalized</span>
                                <?php else: ?>
                                    <form action="<?= e(url('admin/orders.php')) ?>" method="POST" class="d-flex gap-1 align-items-center">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?= (int) $ord['order_id'] ?>">
                                        <select name="order_status" class="form-select form-select-sm" style="width: 130px;">
                                            <?php foreach ($nextOptions as $opt): ?>
                                                <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-navy rounded-pill px-2" data-confirm="Update order #<?= (int) $ord['order_id'] ?> status? (Cancelling restores stock once)">
                                            Save
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= e(url('admin/order-details.php?id=' . (int) $ord['order_id'])) ?>" class="btn btn-sm btn-navy rounded-pill px-3">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top bg-white">
            <nav aria-label="Admin orders pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($buildOrdersUrl(['page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
