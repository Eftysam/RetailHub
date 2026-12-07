<?php
/**
 * RetailHub - Public Storefront Footer
 */
$footerCategories = array_slice(getAllCategories($pdo), 0, 5);
?>
</main>

<footer id="contact" class="rh-footer mt-5 pt-5 pb-4 text-light">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="rh-brand-badge"><i class="bi bi-bag-check-fill"></i></span>
                    <span class="fs-4 fw-bold text-white">Retail<span class="text-accent">Hub</span></span>
                </div>
                <p class="text-white-50 small lh-lg mb-3">
                    Your trusted online retail destination in Bangladesh for curated electronics, fashion, home living, groceries, and everyday essentials in BDT (৳).
                </p>
                <div class="d-flex gap-2">
                    <span class="badge bg-white bg-opacity-10 text-white fw-normal px-3 py-2">
                        <i class="bi bi-cash-coin me-1 text-accent"></i> Cash on Delivery
                    </span>
                    <span class="badge bg-white bg-opacity-10 text-white fw-normal px-3 py-2">
                        <i class="bi bi-currency-exchange me-1 text-accent"></i> ৳ BDT Pricing
                    </span>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Quick Links</h6>
                <ul class="list-unstyled small rh-footer-links">
                    <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(url('shop.php')) ?>">All Products</a></li>
                    <li><a href="<?= e(url('cart.php')) ?>">Shopping Cart</a></li>
                    <li><a href="<?= e(url('wishlist.php')) ?>">Wishlist</a></li>
                    <li><a href="<?= e(url('my-orders.php')) ?>">Track Orders</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Top Categories</h6>
                <ul class="list-unstyled small rh-footer-links">
                    <?php foreach ($footerCategories as $cat): ?>
                        <li>
                            <a href="<?= e(url('shop.php?category=' . (int) $cat['category_id'])) ?>">
                                <?= e($cat['category_name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Customer Support</h6>
                <ul class="list-unstyled small text-white-50 rh-footer-contact">
                    <li><i class="bi bi-geo-alt text-accent me-2"></i>House 12, Road 4, Dhanmondi, Dhaka 1205</li>
                    <li><i class="bi bi-telephone text-accent me-2"></i>+880 1711-000001</li>
                    <li><i class="bi bi-envelope text-accent me-2"></i>support@retailhub.com</li>
                    <li><i class="bi bi-clock text-accent me-2"></i>Sat – Thu: 9:00 AM – 8:00 PM</li>
                </ul>
            </div>
        </div>

        <hr class="border-white border-opacity-10 my-4">

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-white-50">
            <span>&copy; <?= date('Y') ?> <?= APP_NAME ?>. University Web Engineering Project.</span>
            <span>All prices displayed in Bangladeshi Taka (৳ BDT).</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
