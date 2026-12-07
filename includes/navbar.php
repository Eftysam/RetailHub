<?php
/**
 * RetailHub - Customer Navigation Bar
 */
$navCategories = getAllCategories($pdo);
$cartCount     = isCustomer() ? getCartItemCount($pdo, currentUserId()) : 0;
$wishlistCount = isCustomer() ? getWishlistCount($pdo, currentUserId()) : 0;
$currentPage   = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$searchQuery   = trim($_GET['search'] ?? '');
?>
<div class="rh-topbar py-1 d-none d-lg-block">
    <div class="container d-flex justify-content-between align-items-center small">
        <span><i class="bi bi-truck me-1 text-accent"></i> Fast Delivery across Bangladesh &bull; Cash on Delivery Available</span>
        <span><i class="bi bi-shield-check me-1 text-accent"></i> All Prices in Bangladeshi Taka (৳ BDT)</span>
    </div>
</div>

<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top rh-navbar border-bottom">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(url('index.php')) ?>">
            <span class="rh-brand-badge"><i class="bi bi-bag-check-fill"></i></span>
            <span class="rh-brand-text">Retail<span class="text-accent">Hub</span></span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#retailHubNavbar" aria-controls="retailHubNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="retailHubNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'shop.php' ? 'active' : '' ?>" href="<?= e(url('shop.php')) ?>">Shop</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Categories
                    </a>
                    <ul class="dropdown-menu rh-dropdown shadow-sm border-0">
                        <li><a class="dropdown-item fw-semibold" href="<?= e(url('shop.php')) ?>">All Products</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($navCategories as $cat): ?>
                            <li>
                                <a class="dropdown-item" href="<?= e(url('shop.php?category=' . (int) $cat['category_id'])) ?>">
                                    <?= e($cat['category_name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url('index.php#about')) ?>">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url('index.php#contact')) ?>">Contact</a>
                </li>
            </ul>

            <form class="d-flex rh-nav-search me-lg-3 my-2 my-lg-0" action="<?= e(url('shop.php')) ?>" method="GET" role="search">
                <div class="input-group input-group-sm">
                    <input type="search" name="search" class="form-control border-end-0" placeholder="Search products..." value="<?= e($searchQuery) ?>" aria-label="Search products">
                    <button class="btn btn-outline-secondary border-start-0 bg-white text-navy" type="submit" aria-label="Search">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>

            <div class="d-flex align-items-center gap-2">
                <?php if (isCustomer()): ?>
                    <a href="<?= e(url('wishlist.php')) ?>" class="btn rh-icon-btn position-relative" title="Wishlist" aria-label="Wishlist">
                        <i class="bi bi-heart"></i>
                        <?php if ($wishlistCount > 0): ?>
                            <span class="rh-badge-count"><?= $wishlistCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= e(url('cart.php')) ?>" class="btn rh-icon-btn position-relative" title="Shopping Cart" aria-label="Shopping Cart">
                        <i class="bi bi-cart3"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="rh-badge-count bg-accent"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-navy btn-sm dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> <?= e(explode(' ', currentUserName())[0]) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end rh-dropdown shadow-sm border-0">
                            <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="<?= e(url('my-orders.php')) ?>"><i class="bi bi-box-seam me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="<?= e(url('wishlist.php')) ?>"><i class="bi bi-heart me-2"></i>Wishlist</a></li>
                            <li><a class="dropdown-item" href="<?= e(url('cart.php')) ?>"><i class="bi bi-cart3 me-2"></i>Shopping Cart</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php elseif (isAdmin()): ?>
                    <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-accent btn-sm rounded-pill px-3">
                        <i class="bi bi-speedometer2 me-1"></i> Admin Dashboard
                    </a>
                    <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">Logout</a>
                <?php else: ?>
                    <a href="<?= e(url('cart.php')) ?>" class="btn rh-icon-btn position-relative" title="Shopping Cart" aria-label="Shopping Cart">
                        <i class="bi bi-cart3"></i>
                    </a>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">Login</a>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-accent btn-sm rounded-pill px-3">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
