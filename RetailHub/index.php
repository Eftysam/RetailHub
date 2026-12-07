<?php
/**
 * RetailHub - Customer Storefront Homepage
 */
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Home — Shop Quality Products in BDT';

// 1. Live store highlights for hero metrics
$totalActiveProducts = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$totalCategories     = (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

// 2. Fetch categories with active product counts
$categoriesStmt = $pdo->query(
    "SELECT c.category_id, c.category_name, c.description,
            COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id AND p.status = 'active'
     GROUP BY c.category_id, c.category_name, c.description
     ORDER BY c.category_name ASC"
);
$categories = $categoriesStmt->fetchAll();

// 3. Fetch 8 featured active products (prioritizing in-stock items)
$featuredStmt = $pdo->query(
    "SELECT p.*, c.category_name
     FROM products p
     INNER JOIN categories c ON c.category_id = p.category_id
     WHERE p.status = 'active'
     ORDER BY (p.stock_quantity > 0) DESC, p.product_id ASC
     LIMIT 8"
);
$featuredProducts = $featuredStmt->fetchAll();

// 4. Fetch 4 trending products based on real non-cancelled order_items sales volume
$trendingStmt = $pdo->query(
    "SELECT p.*, c.category_name, COALESCE(sales.units_sold, 0) AS units_sold
     FROM products p
     INNER JOIN categories c ON c.category_id = p.category_id
     LEFT JOIN (
         SELECT oi.product_id, SUM(oi.quantity) AS units_sold
         FROM order_items oi
         INNER JOIN orders o ON o.order_id = oi.order_id
         WHERE o.order_status <> 'Cancelled' AND oi.product_id IS NOT NULL
         GROUP BY oi.product_id
     ) sales ON sales.product_id = p.product_id
     WHERE p.status = 'active'
     ORDER BY units_sold DESC, p.stock_quantity DESC, p.product_id DESC
     LIMIT 4"
);
$trendingProducts = $trendingStmt->fetchAll();

// Category icon mapper
$categoryIcons = [
    'Electronics & Gadgets' => 'bi-cpu',
    'Fashion & Apparel'     => 'bi-bag-heart',
    'Home & Living'         => 'bi-lamp',
    'Beauty & Personal Care'=> 'bi-stars',
    'Groceries & Essentials'=> 'bi-basket2',
    'Sports & Fitness'      => 'bi-trophy',
    'Books & Stationery'    => 'bi-journal-richtext',
];

require __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<section class="rh-hero text-white py-5">
    <div class="container py-lg-4 position-relative" style="z-index: 1;">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <span class="rh-hero-pill mb-3">
                    <i class="bi bi-lightning-charge-fill text-accent"></i>
                    Trusted Online Retail Store in Bangladesh
                </span>
                <h1 class="display-5 fw-bold lh-sm mb-3">
                    Smart Everyday Shopping with Transparent <span class="text-accent">৳ BDT</span> Pricing
                </h1>
                <p class="lead text-white-50 mb-4" style="max-width: 580px;">
                    Explore curated electronics, fashion, home living, groceries, and fitness essentials with live stock tracking and hassle-free Cash on Delivery.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent btn-lg rounded-pill px-4 shadow-sm">
                        <i class="bi bi-bag me-2"></i>Shop Now
                    </a>
                    <a href="#categories" class="btn btn-outline-light btn-lg rounded-pill px-4">
                        Explore Categories
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-4 pt-2 small text-white-50">
                    <div>
                        <strong class="text-white fs-5 d-block"><?= $totalActiveProducts ?>+</strong>
                        Curated Products
                    </div>
                    <div class="vr bg-white opacity-25"></div>
                    <div>
                        <strong class="text-white fs-5 d-block"><?= $totalCategories ?></strong>
                        Store Categories
                    </div>
                    <div class="vr bg-white opacity-25"></div>
                    <div>
                        <strong class="text-white fs-5 d-block">COD</strong>
                        Cash on Delivery
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="rh-hero-panel p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold text-white">Popular Picks Today</span>
                        <a href="<?= e(url('shop.php')) ?>" class="text-accent small text-decoration-none fw-semibold">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="row g-3">
                        <?php foreach (array_slice($trendingProducts, 0, 2) as $heroItem): ?>
                            <div class="col-6">
                                <a href="<?= e(url('product-details.php?id=' . (int) $heroItem['product_id'])) ?>" class="text-decoration-none">
                                    <div class="rh-hero-mini-card h-100">
                                        <img src="<?= e(productImageUrl($heroItem['image'])) ?>" alt="<?= e($heroItem['product_name']) ?>" class="img-fluid rounded-3 mb-2" style="aspect-ratio:4/3; object-fit:cover;">
                                        <div class="small fw-bold text-navy text-truncate"><?= e($heroItem['product_name']) ?></div>
                                        <div class="text-accent fw-bold small mt-1"><?= e(formatBDT($heroItem['price'])) ?></div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3 pt-3 border-top border-white border-opacity-10 d-flex align-items-center justify-content-between small text-white-50">
                        <span><i class="bi bi-check-circle-fill text-accent me-1"></i> Real-time MySQL Inventory</span>
                        <span><i class="bi bi-shield-check text-accent me-1"></i> Safe Checkout</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Categories -->
<section id="categories" class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="rh-section-eyebrow">Browse by Department</span>
                <h2 class="h3 fw-bold text-navy mb-0">Featured Categories</h2>
            </div>
            <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3 align-self-start">
                All Products <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-3">
            <?php foreach ($categories as $category):
                $icon = $categoryIcons[$category['category_name']] ?? 'bi-grid';
            ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="<?= e(url('shop.php?category=' . (int) $category['category_id'])) ?>" class="rh-category-card">
                        <div class="rh-category-icon">
                            <i class="bi <?= e($icon) ?>"></i>
                        </div>
                        <h3 class="h6 fw-bold text-navy mb-1"><?= e($category['category_name']) ?></h3>
                        <p class="small text-muted mb-2"><?= e(truncateText($category['description'], 58)) ?></p>
                        <span class="badge bg-light text-navy border">
                            <?= (int) $category['product_count'] ?> Products
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="rh-section-eyebrow">Handpicked Storefront</span>
                <h2 class="h3 fw-bold text-navy mb-0">Featured Products</h2>
            </div>
            <a href="<?= e(url('shop.php')) ?>" class="btn btn-navy btn-sm rounded-pill px-3 align-self-start">
                Browse Full Catalog <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredProducts as $product): ?>
                <?php require __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Promotional Banner -->
<section class="py-5">
    <div class="container">
        <div class="rh-promo-banner p-4 p-lg-5 shadow-sm">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge bg-accent rounded-pill px-3 py-2 mb-3">Special Store Promise</span>
                    <h2 class="h2 fw-bold text-navy mb-2">Shop Smarter with Nationwide Cash on Delivery</h2>
                    <p class="text-muted mb-0">
                        No hidden fees or dollar conversions — pay directly in Bangladeshi Taka (৳ BDT) when your package arrives at your doorstep in Dhaka, Chattogram, Sylhet, or anywhere in Bangladesh.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= e(url('shop.php?availability=in_stock')) ?>" class="btn btn-navy btn-lg rounded-pill px-4">
                        <i class="bi bi-bag-check me-2 text-accent"></i>Shop In-Stock Items
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Trending Products -->
<section class="py-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="rh-section-eyebrow">Customer Favorites</span>
                <h2 class="h3 fw-bold text-navy mb-0">Trending Products</h2>
            </div>
            <a href="<?= e(url('shop.php?sort=popular')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3 align-self-start">
                See Best Sellers <i class="bi bi-fire ms-1 text-accent"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($trendingProducts as $product): ?>
                <?php require __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="py-5 mt-3 bg-white border-top">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 640px;">
            <span class="rh-section-eyebrow">Why Choose RetailHub</span>
            <h2 class="h3 fw-bold text-navy">Built for Reliable Everyday Shopping</h2>
            <p class="text-muted mb-0">
                RetailHub combines clean online shopping with real-time inventory accuracy so you always know what is ready to ship.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="rh-card p-4 h-100">
                    <div class="rh-category-icon mb-3"><i class="bi bi-cash-stack"></i></div>
                    <h3 class="h5 fw-bold text-navy">100% ৳ BDT Pricing</h3>
                    <p class="text-muted small mb-0">Every item, cart subtotal, and checkout total is transparently displayed in Bangladeshi Taka with Cash on Delivery support.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="rh-card p-4 h-100">
                    <div class="rh-category-icon mb-3"><i class="bi bi-box2-heart"></i></div>
                    <h3 class="h5 fw-bold text-navy">Live Stock Visibility</h3>
                    <p class="text-muted small mb-0">Clear In Stock, Low Stock, and Out of Stock badges synced directly with our MySQL store inventory.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="rh-card p-4 h-100">
                    <div class="rh-category-icon mb-3"><i class="bi bi-truck"></i></div>
                    <h3 class="h5 fw-bold text-navy">Fast Order Tracking</h3>
                    <p class="text-muted small mb-0">Track every order seamlessly from Pending to Processing and Completed right from your customer account.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
