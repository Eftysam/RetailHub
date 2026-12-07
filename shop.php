<?php
/**
 * RetailHub - Shop Catalog Page (SSR Fallback + Live JSON API Fetch Integration)
 */
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Shop All Products';

// Sanitize filter inputs
$search       = trim($_GET['search'] ?? '');
$categoryId   = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$availability = in_array($_GET['availability'] ?? 'all', ['all', 'in_stock', 'low_stock'], true)
    ? ($_GET['availability'] ?? 'all')
    : 'all';
$sort         = in_array($_GET['sort'] ?? 'newest', ['newest', 'popular', 'price_asc', 'price_desc', 'name_asc'], true)
    ? ($_GET['sort'] ?? 'newest')
    : 'newest';
$minPriceRaw  = trim($_GET['min_price'] ?? '');
$maxPriceRaw  = trim($_GET['max_price'] ?? '');
$minPrice     = is_numeric($minPriceRaw) && (float) $minPriceRaw >= 0 ? (float) $minPriceRaw : null;
$maxPrice     = is_numeric($maxPriceRaw) && (float) $maxPriceRaw >= 0 ? (float) $maxPriceRaw : null;
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 12;

// Fetch categories with active product count for sidebar
$catStmt = $pdo->query(
    "SELECT c.category_id, c.category_name, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id AND p.status = 'active'
     GROUP BY c.category_id, c.category_name
     ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

// Determine active category name if selected
$activeCategoryName = 'All Products';
foreach ($categories as $cat) {
    if ((int) $cat['category_id'] === $categoryId) {
        $activeCategoryName = $cat['category_name'];
        $pageTitle = $cat['category_name'] . ' — Shop';
        break;
    }
}

// Fetch matching products using shared PDO helper (SSR fallback)
$shopData = fetchShopProducts($pdo, [
    'search'       => $search,
    'category'     => $categoryId,
    'availability' => $availability,
    'sort'         => $sort,
    'min_price'    => $minPrice,
    'max_price'    => $maxPrice,
    'page'         => $page,
    'per_page'     => $perPage,
]);

$products      = $shopData['products'];
$totalProducts = $shopData['total'];
$page          = $shopData['page'];
$totalPages    = $shopData['total_pages'];

// Helper to build filter/pagination URLs preserving current query state
$buildShopUrl = static function (array $overrides = []) use ($search, $categoryId, $availability, $sort, $minPriceRaw, $maxPriceRaw): string {
    $query = array_filter([
        'search'       => $overrides['search'] ?? $search,
        'category'     => $overrides['category'] ?? ($categoryId > 0 ? $categoryId : ''),
        'availability' => $overrides['availability'] ?? ($availability !== 'all' ? $availability : ''),
        'sort'         => $overrides['sort'] ?? ($sort !== 'newest' ? $sort : ''),
        'min_price'    => $overrides['min_price'] ?? $minPriceRaw,
        'max_price'    => $overrides['max_price'] ?? $maxPriceRaw,
        'page'         => $overrides['page'] ?? '',
    ], static fn ($v) => $v !== '' && $v !== null && $v !== 0);

    return url('shop.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
};

$hasActiveFilters = $search !== '' || $categoryId > 0 || $availability !== 'all' || $minPrice !== null || $maxPrice !== null;

require __DIR__ . '/includes/header.php';
?>

<div id="shopCatalogApp"
     data-api-url="<?= e(url('api/products.php')) ?>"
     data-shop-url="<?= e(url('shop.php')) ?>"
     data-cart-url="<?= e(url('cart.php')) ?>"
     data-wishlist-url="<?= e(url('wishlist.php')) ?>"
     data-csrf="<?= e(getCsrfToken()) ?>">

    <section class="bg-white border-bottom py-4">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Shop</li>
                    <?php if ($categoryId > 0): ?>
                        <li class="breadcrumb-item active" aria-current="page" id="shopBreadcrumbCategory"><?= e($activeCategoryName) ?></li>
                    <?php endif; ?>
                </ol>
            </nav>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <h1 class="h3 fw-bold text-navy mb-1" id="shopHeadingTitle"><?= e($activeCategoryName) ?></h1>
                    <p class="text-muted small mb-0" id="shopResultsSummary">
                        Showing <?= count($products) ?> of <?= $totalProducts ?> product<?= $totalProducts === 1 ? '' : 's' ?>
                        <?php if ($search !== ''): ?>
                            for "<strong><?= e($search) ?></strong>"
                        <?php endif; ?>
                    </p>
                </div>
                <a href="<?= e(url('shop.php')) ?>" id="shopClearFiltersBtn" class="btn btn-outline-secondary btn-sm rounded-pill align-self-start <?= $hasActiveFilters ? '' : 'd-none' ?>">
                    <i class="bi bi-x-circle me-1"></i> Clear All Filters
                </a>
            </div>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4">
                <!-- Left Filter Sidebar -->
                <aside class="col-lg-3">
                    <div class="rh-filter-card mb-4">
                        <h2 class="h6 fw-bold text-navy mb-3">Categories</h2>
                        <div class="d-flex flex-column gap-1" id="shopCategoryList">
                            <a href="<?= e($buildShopUrl(['category' => '', 'page' => ''])) ?>"
                               data-category-id="0"
                               data-category-name="All Products"
                               class="rh-filter-link <?= $categoryId === 0 ? 'active' : '' ?>">
                                <span>All Categories</span>
                                <span class="badge bg-secondary bg-opacity-25 text-reset rounded-pill">
                                    <?= array_sum(array_column($categories, 'product_count')) ?>
                                </span>
                            </a>
                            <?php foreach ($categories as $cat):
                                $isCatActive = $categoryId === (int) $cat['category_id'];
                            ?>
                                <a href="<?= e($buildShopUrl(['category' => (int) $cat['category_id'], 'page' => ''])) ?>"
                                   data-category-id="<?= (int) $cat['category_id'] ?>"
                                   data-category-name="<?= e($cat['category_name']) ?>"
                                   class="rh-filter-link <?= $isCatActive ? 'active' : '' ?>">
                                    <span class="text-truncate me-2"><?= e($cat['category_name']) ?></span>
                                    <span class="badge bg-secondary bg-opacity-25 text-reset rounded-pill">
                                        <?= (int) $cat['product_count'] ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="rh-filter-card">
                        <h2 class="h6 fw-bold text-navy mb-3">Refine Results</h2>
                        <form id="shopFilterForm" action="<?= e(url('shop.php')) ?>" method="GET">
                            <input type="hidden" id="filterCategoryInput" name="category" value="<?= $categoryId > 0 ? $categoryId : '' ?>">
                            <input type="hidden" id="filterSortInput" name="sort" value="<?= e($sort) ?>">

                            <div class="mb-3">
                                <label for="filterSearch" class="form-label small fw-semibold">Keyword</label>
                                <input type="text" id="filterSearch" name="search" class="form-control form-control-sm" placeholder="Search name or keyword..." value="<?= e($search) ?>">
                            </div>

                            <div class="mb-3">
                                <label for="filterAvailability" class="form-label small fw-semibold">Availability</label>
                                <select id="filterAvailability" name="availability" class="form-select form-select-sm">
                                    <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>All Products</option>
                                    <option value="in_stock" <?= $availability === 'in_stock' ? 'selected' : '' ?>>In Stock Only</option>
                                    <option value="low_stock" <?= $availability === 'low_stock' ? 'selected' : '' ?>>Low Stock (1–<?= LOW_STOCK_THRESHOLD ?>)</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Price Range (৳ BDT)</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" id="filterMinPrice" name="min_price" class="form-control form-control-sm" min="0" step="10" placeholder="Min ৳" value="<?= e($minPriceRaw) ?>">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" id="filterMaxPrice" name="max_price" class="form-control form-control-sm" min="0" step="10" placeholder="Max ৳" value="<?= e($maxPriceRaw) ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-navy btn-sm rounded-pill">Apply Filters</button>
                                <a href="<?= e(url('shop.php')) ?>" id="shopResetBtn" class="btn btn-outline-secondary btn-sm rounded-pill">Reset</a>
                            </div>
                        </form>
                    </div>
                </aside>

                <!-- Product Grid -->
                <div class="col-lg-9">
                    <div class="bg-white border rounded-3 p-3 mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                        <span class="small text-muted" id="shopPageIndicator">
                            Page <strong><?= $page ?></strong> of <strong><?= $totalPages ?></strong>
                        </span>
                        <form id="shopSortForm" action="<?= e(url('shop.php')) ?>" method="GET" class="d-flex align-items-center gap-2">
                            <?php if ($search !== ''): ?><input type="hidden" name="search" value="<?= e($search) ?>"><?php endif; ?>
                            <?php if ($categoryId > 0): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
                            <?php if ($availability !== 'all'): ?><input type="hidden" name="availability" value="<?= e($availability) ?>"><?php endif; ?>
                            <?php if ($minPriceRaw !== ''): ?><input type="hidden" name="min_price" value="<?= e($minPriceRaw) ?>"><?php endif; ?>
                            <?php if ($maxPriceRaw !== ''): ?><input type="hidden" name="max_price" value="<?= e($maxPriceRaw) ?>"><?php endif; ?>
                            <label for="sortSelect" class="small text-muted text-nowrap mb-0">Sort by:</label>
                            <select id="sortSelect" name="sort" class="form-select form-select-sm" onchange="if (!window.rhShopAjaxActive) { this.form.submit(); }">
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Best Selling</option>
                                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High (৳)</option>
                                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low (৳)</option>
                                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                            </select>
                        </form>
                    </div>

                    <!-- Loading & Error States for Live API Fetch -->
                    <div id="shopLoadingState" class="rh-card p-5 text-center mb-4 d-none" aria-live="polite">
                        <div class="spinner-border text-navy mb-2" role="status">
                            <span class="visually-hidden">Loading products...</span>
                        </div>
                        <div class="small text-muted">Loading products...</div>
                    </div>

                    <div id="shopErrorState" class="alert alert-danger d-none align-items-center justify-content-between mb-4" role="alert">
                        <span id="shopErrorMessage"><i class="bi bi-exclamation-triangle me-1"></i> Failed to load products.</span>
                        <button type="button" id="shopRetryBtn" class="btn btn-sm btn-outline-danger rounded-pill px-3">Retry</button>
                    </div>

                    <!-- Dynamic / Server-Rendered Products Container -->
                    <div id="shopProductsContainer">
                        <?php if (empty($products)): ?>
                            <div class="rh-card p-5 text-center">
                                <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-search"></i></div>
                                <h2 class="h5 fw-bold text-navy">No matching products found</h2>
                                <p class="text-muted small mb-4">Try adjusting your search keywords, category selection, or BDT price range.</p>
                                <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent rounded-pill px-4">Browse All Products</a>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php
                                $cardColClass = 'col-sm-6 col-xl-4';
                                foreach ($products as $product):
                                    require __DIR__ . '/includes/product-card.php';
                                endforeach;
                                unset($cardColClass);
                                ?>
                            </div>

                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Product pagination" class="mt-5">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link" href="<?= e($buildShopUrl(['page' => max(1, $page - 1)])) ?>">Previous</a>
                                        </li>
                                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                                <a class="page-link" href="<?= e($buildShopUrl(['page' => $p])) ?>"><?= $p ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                            <a class="page-link" href="<?= e($buildShopUrl(['page' => min($totalPages, $page + 1)])) ?>">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
