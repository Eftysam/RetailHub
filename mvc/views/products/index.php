<?php
/**
 * RetailHub - Admin Product List View (MVC)
 */
?>

<!-- Filter & Action Toolbar -->
<div class="rh-table-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <h2 class="h5 fw-bold text-navy mb-0">Product Catalog (<?= (int) $totalProducts ?>)</h2>
            <small class="text-muted">Manage pricing in ৳ BDT, stock levels, and visibility.</small>
        </div>
        <a href="<?= e(url('admin/add-product.php')) ?>" class="btn btn-accent rounded-pill px-4">
            <i class="bi bi-plus-lg me-1"></i> Add New Product
        </a>
    </div>

    <form action="<?= e(url('admin/products.php')) ?>" method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="prodSearch" class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" id="prodSearch" name="search" class="form-control form-control-sm" placeholder="Product name, description, or category..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <label for="prodCat" class="form-label small fw-semibold mb-1">Category</label>
            <select id="prodCat" name="category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryId === (int) $cat['category_id'] ? 'selected' : '' ?>>
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="prodStock" class="form-label small fw-semibold mb-1">Stock</label>
            <select id="prodStock" name="stock" class="form-select form-select-sm">
                <option value="all" <?= $stockState === 'all' ? 'selected' : '' ?>>All Stock</option>
                <option value="in_stock" <?= $stockState === 'in_stock' ? 'selected' : '' ?>>In Stock (&gt;<?= LOW_STOCK_THRESHOLD ?>)</option>
                <option value="low_stock" <?= $stockState === 'low_stock' ? 'selected' : '' ?>>Low Stock (1–<?= LOW_STOCK_THRESHOLD ?>)</option>
                <option value="out_of_stock" <?= $stockState === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock (0)</option>
            </select>
        </div>
        <div class="col-md-1">
            <label for="prodStatus" class="form-label small fw-semibold mb-1">Status</label>
            <select id="prodStatus" name="status" class="form-select form-select-sm">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-navy btn-sm flex-grow-1 rounded-pill">Filter</button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Reset</a>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="rh-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Product</th>
                    <th>Category</th>
                    <th>Price (BDT)</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            No products match your current search or filter criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $prod):
                        $stockQty  = (int) $prod['stock_quantity'];
                        $stockInfo = getStockStatus($stockQty);
                    ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e(productImageUrl($prod['image'])) ?>" alt="<?= e($prod['product_name']) ?>" class="rounded-3 border" style="width: 54px; height: 42px; object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold text-navy"><?= e($prod['product_name']) ?></div>
                                        <small class="text-muted">#<?= (int) $prod['product_id'] ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="small"><?= e($prod['category_name']) ?></td>
                            <td class="fw-bold text-navy"><?= e(formatBDT($prod['price'])) ?></td>
                            <td>
                                <span class="badge bg-<?= e($stockInfo['badge']) ?> rounded-pill me-1"><?= e($stockInfo['label']) ?></span>
                                <small class="text-muted">(<?= $stockQty ?>)</small>
                            </td>
                            <td>
                                <?php if ($prod['status'] === 'active'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <a href="<?= e(url('admin/edit-product.php?id=' . (int) $prod['product_id'])) ?>" class="btn btn-sm btn-outline-navy rounded-pill px-3 me-1">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <form action="<?= e(url('admin/products.php')) ?>" method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?= (int) $prod['product_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm="Permanently delete '<?= e($prod['product_name']) ?>'?">
                                        <i class="bi bi-trash"></i>
                                    </button>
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
            <nav aria-label="Admin products pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($buildAdminProductsUrl(['page' => max(1, $page - 1)])) ?>">Previous</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($buildAdminProductsUrl(['page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($buildAdminProductsUrl(['page' => min($totalPages, $page + 1)])) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
