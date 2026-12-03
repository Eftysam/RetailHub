<?php
/**
 * RetailHub - Product Details Page
 */
require_once __DIR__ . '/includes/init.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$product   = null;

if ($productId && $productId > 0) {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.category_name
         FROM products p
         INNER JOIN categories c ON c.category_id = p.category_id
         WHERE p.product_id = ? AND p.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
}

$pageTitle = $product ? $product['product_name'] : 'Product Not Found';

// Related products in the same category
$relatedProducts = [];
if ($product) {
    $relStmt = $pdo->prepare(
        "SELECT p.*, c.category_name
         FROM products p
         INNER JOIN categories c ON c.category_id = p.category_id
         WHERE p.category_id = ? AND p.product_id <> ? AND p.status = 'active'
         ORDER BY (p.stock_quantity > 0) DESC, p.product_id DESC
         LIMIT 4"
    );
    $relStmt->execute([(int) $product['category_id'], (int) $product['product_id']]);
    $relatedProducts = $relStmt->fetchAll();
}

$cartEnabled     = is_file(ROOT_PATH . '/cart.php');
$wishlistEnabled = is_file(ROOT_PATH . '/wishlist.php');

require __DIR__ . '/includes/header.php';
?>

<section class="py-4 py-lg-5">
    <div class="container">
        <?php if (!$product): ?>
            <div class="rh-card p-5 text-center mx-auto" style="max-width: 560px;">
                <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                <h1 class="h4 fw-bold text-navy mb-2">Product Not Found</h1>
                <p class="text-muted small mb-4">
                    The product you are looking for does not exist or is currently unavailable.
                </p>
                <a href="<?= e(url('shop.php')) ?>" class="btn btn-navy rounded-pill px-4">
                    <i class="bi bi-arrow-left me-1"></i> Back to Shop
                </a>
            </div>
        <?php else:
            $stockQty  = (int) $product['stock_quantity'];
            $stockInfo = getStockStatus($stockQty);
            $isInStock = $stockQty > 0;
        ?>
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(url('shop.php')) ?>" class="text-decoration-none">Shop</a></li>
                    <li class="breadcrumb-item">
                        <a href="<?= e(url('shop.php?category=' . (int) $product['category_id'])) ?>" class="text-decoration-none">
                            <?= e($product['category_name']) ?>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($product['product_name']) ?></li>
                </ol>
            </nav>

            <div class="row g-4 g-lg-5 align-items-start">
                <!-- Product Visual -->
                <div class="col-lg-6">
                    <div class="rh-detail-image-box shadow-sm position-relative">
                        <img src="<?= e(productImageUrl($product['image'])) ?>" alt="<?= e($product['product_name']) ?>">
                        <span class="badge bg-<?= e($stockInfo['badge']) ?> position-absolute top-0 start-0 m-3 rounded-pill px-3 py-2 shadow-sm">
                            <?= e($stockInfo['label']) ?>
                        </span>
                    </div>
                </div>

                <!-- Product Information -->
                <div class="col-lg-6">
                    <div class="rh-card p-4 p-lg-5">
                        <a href="<?= e(url('shop.php?category=' . (int) $product['category_id'])) ?>" class="badge bg-light text-accent border text-decoration-none px-3 py-2 mb-3">
                            <i class="bi bi-tag me-1"></i><?= e($product['category_name']) ?>
                        </a>

                        <h1 class="h2 fw-bold text-navy mb-3"><?= e($product['product_name']) ?></h1>

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4 pb-3 border-bottom">
                            <span class="rh-price display-6"><?= e(formatBDT($product['price'])) ?></span>
                            <span class="badge bg-<?= e($stockInfo['badge']) ?> rounded-pill px-3 py-2">
                                <?php if ($stockQty > LOW_STOCK_THRESHOLD): ?>
                                    In Stock (<?= $stockQty ?> units available)
                                <?php elseif ($stockQty > 0): ?>
                                    Low Stock (Only <?= $stockQty ?> left)
                                <?php else: ?>
                                    Out of Stock
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="mb-4">
                            <h2 class="h6 fw-bold text-navy mb-2">Product Description</h2>
                            <p class="text-muted lh-lg mb-0">
                                <?= nl2br(e($product['description'] ?: 'Quality retail item available at RetailHub.')) ?>
                            </p>
                        </div>

                        <!-- Order & Wishlist Controls -->
                        <?php if ($cartEnabled): ?>
                            <?php if ($isInStock): ?>
                                <form action="<?= e(url('cart.php')) ?>" method="POST" class="mb-3">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">

                                    <div class="row g-2 align-items-center">
                                        <div class="col-sm-4">
                                            <label for="qtyInput" class="form-label small fw-semibold mb-1">Quantity</label>
                                            <input type="number" id="qtyInput" name="quantity" class="form-control" value="1" min="1" max="<?= $stockQty ?>" required>
                                        </div>
                                        <div class="col-sm-8 d-grid align-self-end">
                                            <button type="submit" class="btn btn-accent btn-lg rounded-pill">
                                                <i class="bi bi-cart-plus me-2"></i>Add to Cart
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-danger small mb-3">
                                    <i class="bi bi-x-octagon me-1"></i> This item is currently out of stock and cannot be added to cart.
                                </div>
                            <?php endif; ?>

                            <?php if ($wishlistEnabled): ?>
                                <form action="<?= e(url('wishlist.php')) ?>" method="POST" class="d-grid mb-4">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                                    <button type="submit" class="btn btn-outline-navy rounded-pill">
                                        <i class="bi bi-heart me-2"></i>Save to Wishlist
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="alert alert-light border small mb-4">
                                <div class="fw-semibold text-navy mb-1">
                                    <i class="bi bi-cart-check me-1 text-accent"></i> Shopping Cart &amp; Checkout (Phase 5)
                                </div>
                                <span class="text-muted">Cart, Wishlist, and Cash on Delivery checkout buttons will activate automatically once Phase 5 is enabled.</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-4">
                                <a href="<?= e(url('shop.php?category=' . (int) $product['category_id'])) ?>" class="btn btn-navy rounded-pill px-4">
                                    <i class="bi bi-grid me-1"></i> More in <?= e($product['category_name']) ?>
                                </a>
                                <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-navy rounded-pill px-4">
                                    <i class="bi bi-arrow-left me-1"></i> Back to Shop
                                </a>
                            </div>
                        <?php endif; ?>

                        <!-- Trust Info -->
                        <div class="row g-2 pt-2">
                            <div class="col-sm-6">
                                <div class="rh-trust-item small">
                                    <i class="bi bi-cash-coin text-accent me-1"></i>
                                    <strong>Cash on Delivery</strong> across Bangladesh
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="rh-trust-item small">
                                    <i class="bi bi-shield-check text-accent me-1"></i>
                                    <strong>Transparent ৳ BDT</strong> total at checkout
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products -->
            <?php if (!empty($relatedProducts)): ?>
                <div class="mt-5 pt-4 border-top">
                    <div class="d-flex justify-content-between align-items-end mb-4">
                        <div>
                            <span class="rh-section-eyebrow">You May Also Like</span>
                            <h2 class="h4 fw-bold text-navy mb-0">Related Products</h2>
                        </div>
                        <a href="<?= e(url('shop.php?category=' . (int) $product['category_id'])) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">
                            View Category
                        </a>
                    </div>
                    <div class="row g-4">
                        <?php foreach ($relatedProducts as $product): ?>
                            <?php require __DIR__ . '/includes/product-card.php'; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
