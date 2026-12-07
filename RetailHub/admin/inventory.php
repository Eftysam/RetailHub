<?php
/**
 * RetailHub - Admin Inventory & Low-Stock Management
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$pageTitle = 'Inventory Management';

// Handle inline stock quantity update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_stock') {
    requireValidCsrf('admin/inventory.php');

    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
    $stockRaw  = trim($_POST['stock_quantity'] ?? '');

    if ($productId <= 0 || $stockRaw === '' || filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int) $stockRaw < 0) {
        setFlash('danger', 'Stock quantity must be 0 or a positive whole number.');
        redirect('admin/inventory.php');
    }

    $newStock = (int) $stockRaw;

    $updStmt = $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE product_id = ?');
    $updStmt->execute([$newStock, $productId]);

    setFlash('success', 'Inventory updated successfully.');
    redirect('admin/inventory.php');
}

// Live Inventory Overview KPIs
$summaryStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS total_products,
        SUM(CASE WHEN stock_quantity > ? THEN 1 ELSE 0 END) AS in_stock_count,
        SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= ? THEN 1 ELSE 0 END) AS low_stock_count,
        SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END) AS out_of_stock_count
     FROM products'
);
$summaryStmt->execute([LOW_STOCK_THRESHOLD, LOW_STOCK_THRESHOLD]);
$summary = $summaryStmt->fetch();

// Filters & Pagination
$search     = trim($_GET['search'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$stockState = $_GET['stock'] ?? 'all';
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = 15;

$categories = getAllCategories($pdo);

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(p.product_name LIKE ? OR c.category_name LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($categoryId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $categoryId;
}

if ($stockState === 'low_or_out') {
    $where[]  = 'p.stock_quantity <= ?';
    $params[] = LOW_STOCK_THRESHOLD;
} elseif ($stockState === 'low_stock') {
    $where[]  = 'p.stock_quantity > 0 AND p.stock_quantity <= ?';
    $params[] = LOW_STOCK_THRESHOLD;
} elseif ($stockState === 'out_of_stock') {
    $where[] = 'p.stock_quantity <= 0';
} elseif ($stockState === 'in_stock') {
    $where[]  = 'p.stock_quantity > ?';
    $params[] = LOW_STOCK_THRESHOLD;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM products p
     INNER JOIN categories c ON c.category_id = p.category_id
     {$whereSql}"
);
$countStmt->execute($params);
$totalProducts = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$listSql = "SELECT p.product_id, p.product_name, p.price, p.stock_quantity, p.status, p.image, c.category_name
            FROM products p
            INNER JOIN categories c ON c.category_id = p.category_id
            {$whereSql}
            ORDER BY p.stock_quantity ASC, p.product_name ASC
            LIMIT ? OFFSET ?";
$listStmt = $pdo->prepare($listSql);
$idx = 1;
foreach ($params as $val) {
    $listStmt->bindValue($idx++, $val);
}
$listStmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$listStmt->bindValue($idx, $offset, PDO::PARAM_INT);
$listStmt->execute();
$products = $listStmt->fetchAll();

$buildInventoryUrl = static function (array $overrides = []) use ($search, $categoryId, $stockState): string {
    $query = array_filter([
        'search'   => $overrides['search'] ?? $search,
        'category' => $overrides['category'] ?? ($categoryId > 0 ? $categoryId : ''),
        'stock'    => $overrides['stock'] ?? ($stockState !== 'all' ? $stockState : ''),
        'page'     => $overrides['page'] ?? '',
    ], static fn ($v) => $v !== '' && $v !== null && $v !== 0);

    return url('admin/inventory.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
};

require __DIR__ . '/../includes/admin-header.php';
?>

<!-- Inventory KPI Summary -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/inventory.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Products</div>
                        <div class="h3 fw-bold text-navy mb-0"><?= (int) ($summary['total_products'] ?? 0) ?></div>
                    </div>
                    <span class="rh-stat-icon bg-primary-subtle text-navy"><i class="bi bi-boxes"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/inventory.php?stock=in_stock')) ?>" class="text-decoration-none">
            <div class="rh-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Healthy Stock (&gt;<?= LOW_STOCK_THRESHOLD ?>)</div>
                        <div class="h3 fw-bold text-success mb-0"><?= (int) ($summary['in_stock_count'] ?? 0) ?></div>
                    </div>
                    <span class="rh-stat-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/inventory.php?stock=low_stock')) ?>" class="text-decoration-none">
            <div class="rh-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Low Stock (1–<?= LOW_STOCK_THRESHOLD ?>)</div>
                        <div class="h3 fw-bold text-warning-emphasis mb-0"><?= (int) ($summary['low_stock_count'] ?? 0) ?></div>
                    </div>
                    <span class="rh-stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/inventory.php?stock=out_of_stock')) ?>" class="text-decoration-none">
            <div class="rh-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Out of Stock (0)</div>
                        <div class="h3 fw-bold text-danger mb-0"><?= (int) ($summary['out_of_stock_count'] ?? 0) ?></div>
                    </div>
                    <span class="rh-stat-icon bg-danger-subtle text-danger"><i class="bi bi-x-octagon"></i></span>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filters -->
<div class="rh-table-card p-3 p-md-4 mb-4">
    <form action="<?= e(url('admin/inventory.php')) ?>" method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="invSearch" class="form-label small fw-semibold mb-1">Search Product</label>
            <input type="text" id="invSearch" name="search" class="form-control form-control-sm" placeholder="Product name or category..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <label for="invCat" class="form-label small fw-semibold mb-1">Category</label>
            <select id="invCat" name="category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryId === (int) $cat['category_id'] ? 'selected' : '' ?>>
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label for="invStock" class="form-label small fw-semibold mb-1">Stock Alert Filter</label>
            <select id="invStock" name="stock" class="form-select form-select-sm">
                <option value="all" <?= $stockState === 'all' ? 'selected' : '' ?>>All Stock Levels</option>
                <option value="low_or_out" <?= $stockState === 'low_or_out' ? 'selected' : '' ?>>Alerts Only (Low + Out)</option>
                <option value="low_stock" <?= $stockState === 'low_stock' ? 'selected' : '' ?>>Low Stock (1–<?= LOW_STOCK_THRESHOLD ?>)</option>
                <option value="out_of_stock" <?= $stockState === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock (0)</option>
                <option value="in_stock" <?= $stockState === 'in_stock' ? 'selected' : '' ?>>In Stock (&gt;<?= LOW_STOCK_THRESHOLD ?>)</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-navy btn-sm flex-grow-1 rounded-pill">Filter</button>
            <a href="<?= e(url('admin/inventory.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Reset</a>
        </div>
    </form>
</div>

<!-- Inventory Table -->
<div class="rh-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Product</th>
                    <th>Category</th>
                    <th>Price (BDT)</th>
                    <th>Stock Status</th>
                    <th class="pe-4" style="min-width: 220px;">Update Stock Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">No inventory items match the selected filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $prod):
                        $qty = (int) $prod['stock_quantity'];
                        $stockInfo = getStockStatus($qty);
                        $rowClass = $qty <= 0 ? 'table-danger' : ($qty <= LOW_STOCK_THRESHOLD ? 'table-warning' : '');
                    ?>
                        <tr class="<?= $rowClass ?>">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e(productImageUrl($prod['image'])) ?>" alt="<?= e($prod['product_name']) ?>" class="rounded border bg-white" style="width: 48px; height: 36px; object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold text-navy"><?= e($prod['product_name']) ?></div>
                                        <small class="text-muted">Status: <?= e(ucfirst($prod['status'])) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="small"><?= e($prod['category_name']) ?></td>
                            <td class="fw-semibold text-navy"><?= e(formatBDT($prod['price'])) ?></td>
                            <td>
                                <span class="badge bg-<?= e($stockInfo['badge']) ?> rounded-pill px-3 py-1">
                                    <?= e($stockInfo['label']) ?> (<?= $qty ?>)
                                </span>
                            </td>
                            <td class="pe-4">
                                <form action="<?= e(url('admin/inventory.php')) ?>" method="POST" class="d-flex gap-2 align-items-center">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="update_stock">
                                    <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                                    <input type="number" name="stock_quantity" class="form-control form-control-sm" style="width: 90px;" min="0" step="1" value="<?= $qty ?>" aria-label="Stock quantity for <?= e($prod['product_name']) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-navy rounded-pill px-3">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top bg-white">
            <nav aria-label="Inventory pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($buildInventoryUrl(['page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
