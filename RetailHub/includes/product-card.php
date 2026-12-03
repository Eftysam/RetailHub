<?php
/**
 * RetailHub - Reusable Product Card Component
 * Expects `$product` array with keys:
 * product_id, product_name, description, price, stock_quantity, image, category_id, category_name
 */
$stockInfo   = getStockStatus((int) $product['stock_quantity']);
$detailsUrl  = url('product-details.php?id=' . (int) $product['product_id']);
$categoryUrl = url('shop.php?category=' . (int) $product['category_id']);
$imgUrl      = productImageUrl($product['image'] ?? null);
$isInStock   = (int) $product['stock_quantity'] > 0;
$cartEnabled     = is_file(ROOT_PATH . '/cart.php');
$wishlistEnabled = is_file(ROOT_PATH . '/wishlist.php');
$cardColClass    = $cardColClass ?? 'col-sm-6 col-lg-3';
?>
<div class="<?= e($cardColClass) ?>">
    <article class="rh-product-card">
        <a href="<?= e($detailsUrl) ?>" class="rh-product-thumb text-decoration-none">
            <img src="<?= e($imgUrl) ?>" alt="<?= e($product['product_name']) ?>" loading="lazy">
            <span class="badge bg-<?= e($stockInfo['badge']) ?> position-absolute top-0 start-0 m-2 rounded-pill px-2 py-1 shadow-sm" style="font-size: 0.72rem;">
                <?= e($stockInfo['label']) ?>
            </span>
        </a>

        <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="mb-1">
                <a href="<?= e($categoryUrl) ?>" class="text-decoration-none text-accent fw-semibold" style="font-size: 0.78rem;">
                    <?= e($product['category_name']) ?>
                </a>
            </div>

            <h3 class="h6 fw-bold mb-2">
                <a href="<?= e($detailsUrl) ?>" class="text-decoration-none text-navy stretched-link-title">
                    <?= e($product['product_name']) ?>
                </a>
            </h3>

            <p class="text-muted small mb-3 flex-grow-1">
                <?= e(truncateText($product['description'], 75)) ?>
            </p>

            <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                <span class="rh-price fs-5"><?= e(formatBDT($product['price'])) ?></span>
                <small class="<?= e($stockInfo['text_class']) ?> fw-medium">
                    <?= $isInStock ? (int) $product['stock_quantity'] . ' left' : 'Unavailable' ?>
                </small>
            </div>

            <div class="d-flex gap-2">
                <a href="<?= e($detailsUrl) ?>" class="btn btn-navy btn-sm flex-grow-1 rounded-pill">
                    <i class="bi bi-eye me-1"></i> View Details
                </a>
                <?php if ($wishlistEnabled): ?>
                    <form action="<?= e(url('wishlist.php')) ?>" method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                        <button type="submit" class="btn btn-outline-navy btn-sm rounded-pill px-2" title="Save to Wishlist" aria-label="Save to Wishlist">
                            <i class="bi bi-heart"></i>
                        </button>
                    </form>
                <?php endif; ?>
                <?php if ($cartEnabled && $isInStock): ?>
                    <form action="<?= e(url('cart.php')) ?>" method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn btn-accent btn-sm rounded-pill px-3" title="Add to Cart" aria-label="Add to Cart">
                            <i class="bi bi-cart-plus"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </article>
</div>
