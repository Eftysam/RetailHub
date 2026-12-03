<?php
/**
 * RetailHub - Admin Navigation Sidebar (Desktop & Mobile Offcanvas)
 */
$adminCurrent = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');

$adminNavItems = [
    ['file' => 'dashboard.php',   'icon' => 'bi-speedometer2',   'label' => 'Dashboard'],
    ['file' => 'products.php',    'icon' => 'bi-box-seam',       'label' => 'Products', 'matches' => ['products.php', 'add-product.php', 'edit-product.php']],
    ['file' => 'categories.php',  'icon' => 'bi-tags',           'label' => 'Categories'],
    ['file' => 'inventory.php',   'icon' => 'bi-clipboard-data', 'label' => 'Inventory'],
    ['file' => 'orders.php',      'icon' => 'bi-receipt',        'label' => 'Orders', 'matches' => ['orders.php', 'order-details.php']],
    ['file' => 'customers.php',   'icon' => 'bi-people',         'label' => 'Customers'],
    ['file' => 'analytics.php',   'icon' => 'bi-bar-chart-line', 'label' => 'Analytics'],
];

$renderSidebarNav = static function () use ($adminNavItems, $adminCurrent): string {
    ob_start();
    ?>
    <div class="p-3 border-bottom border-white border-opacity-10 d-flex align-items-center gap-2">
        <span class="rh-brand-badge"><i class="bi bi-bag-check-fill"></i></span>
        <div>
            <div class="fw-bold text-white lh-1 fs-5">Retail<span class="text-accent">Hub</span></div>
            <small class="text-white-50" style="font-size: 11px;">Admin Control Panel</small>
        </div>
    </div>

    <nav class="p-3 flex-grow-1">
        <div class="text-uppercase text-white-50 fw-semibold mb-2 px-2" style="font-size: 11px; letter-spacing: .06em;">Management</div>
        <ul class="nav flex-column gap-1">
            <?php foreach ($adminNavItems as $item):
                $matches = $item['matches'] ?? [$item['file']];
                $isActive = in_array($adminCurrent, $matches, true);
            ?>
                <li class="nav-item">
                    <a class="nav-link rh-admin-link <?= $isActive ? 'active' : '' ?>" href="<?= e(url('admin/' . $item['file'])) ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <hr class="border-white border-opacity-10 my-3">

        <ul class="nav flex-column gap-1">
            <li class="nav-item">
                <a class="nav-link rh-admin-link" href="<?= e(url('admin/add-product.php')) ?>">
                    <i class="bi bi-plus-circle"></i>
                    <span>Add New Product</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rh-admin-link" href="<?= e(url('index.php')) ?>">
                    <i class="bi bi-shop"></i>
                    <span>Visit Storefront</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rh-admin-link text-danger-subtle" href="<?= e(url('logout.php')) ?>">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
    <?php
    return ob_get_clean();
};
?>

<!-- Desktop Fixed Sidebar -->
<aside class="rh-admin-sidebar d-none d-lg-flex flex-column text-white">
    <?= $renderSidebarNav() ?>
</aside>

<!-- Mobile Offcanvas Sidebar -->
<div class="offcanvas offcanvas-start rh-admin-sidebar text-white d-lg-none" tabindex="-1" id="adminSidebarOffcanvas" aria-labelledby="adminSidebarOffcanvasLabel">
    <div class="offcanvas-header pb-0 justify-content-end">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column">
        <?= $renderSidebarNav() ?>
    </div>
</div>
