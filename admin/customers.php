<?php
/**
 * RetailHub - Admin Customer Management
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$pageTitle = 'Registered Customers';

$search  = trim($_GET['search'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

$where  = ["u.role = 'customer'"];
$params = [];

if ($search !== '') {
    $where[]  = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u {$whereSql}");
$countStmt->execute($params);
$totalCustomers = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalCustomers / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Select strictly safe non-sensitive user fields (never select password)
$sql = "SELECT u.user_id, u.name, u.email, u.phone, u.address, u.created_at,
               COUNT(o.order_id) AS order_count,
               COALESCE(SUM(CASE WHEN o.order_status = 'Completed' THEN o.total_amount ELSE 0 END), 0) AS completed_spend
        FROM users u
        LEFT JOIN orders o ON o.user_id = u.user_id
        {$whereSql}
        GROUP BY u.user_id, u.name, u.email, u.phone, u.address, u.created_at
        ORDER BY u.created_at DESC, u.user_id DESC
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $val) {
    $stmt->bindValue($idx++, $val);
}
$stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($idx, $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="rh-table-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="h5 fw-bold text-navy mb-0">Registered Customers (<?= $totalCustomers ?>)</h2>
            <small class="text-muted">View customer contact info, order counts, and completed spend in ৳ BDT.</small>
        </div>

        <form action="<?= e(url('admin/customers.php')) ?>" method="GET" class="d-flex gap-2">
            <input type="search" name="search" class="form-control form-control-sm" style="min-width: 240px;" placeholder="Search name, email, or phone..." value="<?= e($search) ?>">
            <button type="submit" class="btn btn-navy btn-sm rounded-pill px-3">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="rh-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Customer</th>
                    <th>Phone</th>
                    <th>Registered</th>
                    <th class="text-center">Orders</th>
                    <th class="text-end">Completed Spend (BDT)</th>
                    <th class="text-end pe-4">Order History</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No matching customers found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $cust): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold text-navy"><?= e($cust['name']) ?></div>
                                <small class="text-muted"><?= e($cust['email']) ?></small>
                            </td>
                            <td class="small"><?= e($cust['phone'] ?: '—') ?></td>
                            <td class="small text-muted"><?= e(date('M d, Y', strtotime($cust['created_at']))) ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-navy border rounded-pill px-3">
                                    <?= (int) $cust['order_count'] ?>
                                </span>
                            </td>
                            <td class="text-end fw-bold text-navy"><?= e(formatBDT($cust['completed_spend'], true)) ?></td>
                            <td class="text-end pe-4">
                                <a href="<?= e(url('admin/orders.php?search=' . urlencode($cust['email']))) ?>" class="btn btn-sm btn-outline-navy rounded-pill px-3">
                                    View Orders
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
            <nav aria-label="Customers pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++):
                        $pUrl = url('admin/customers.php?' . http_build_query(array_filter([
                            'search' => $search !== '' ? $search : null,
                            'page'   => $p,
                        ])));
                    ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($pUrl) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
