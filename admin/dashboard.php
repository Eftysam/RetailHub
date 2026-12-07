<?php
/**
 * RetailHub - Admin Dashboard (KPIs, Charts, Recent Orders & Stock Alerts)
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/analytics.php';

$pageTitle   = 'Admin Dashboard';
$loadChartJs = true;
require __DIR__ . '/../includes/admin-header.php';

$kpis         = getAdminDashboardKpis($pdo);
$monthlyRows  = getMonthlySalesAndOrders($pdo);
$statusDist   = getOrderStatusDistribution($pdo);
$recentOrders = getRecentOrders($pdo, 8);
$bestSellers  = getBestSellingProducts($pdo, 5);
$stockAlerts  = getStockAlertLists($pdo);

$lowStockList = $stockAlerts['low_stock'];
$outStockList = $stockAlerts['out_of_stock'];

$monthLabels  = array_column($monthlyRows, 'month_label');
$monthSales   = array_map(static fn ($r) => (float) $r['completed_sales'], $monthlyRows);
$statusLabels = array_keys($statusDist);
$statusCounts = array_values($statusDist);
$hasOrders    = array_sum($statusCounts) > 0;
?>

<!-- KPI Cards Grid (7 Required Metrics + Analytics Shortcut) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/products.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Products</div>
                        <div class="h3 fw-bold text-navy mb-0"><?= $kpis['total_products'] ?></div>
                    </div>
                    <span class="rh-stat-icon bg-primary-subtle text-navy"><i class="bi bi-box-seam"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/categories.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Categories</div>
                        <div class="h3 fw-bold text-navy mb-0"><?= $kpis['total_categories'] ?></div>
                    </div>
                    <span class="rh-stat-icon bg-warning-subtle text-accent"><i class="bi bi-tags"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/customers.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Customers</div>
                        <div class="h3 fw-bold text-navy mb-0"><?= $kpis['total_customers'] ?></div>
                    </div>
                    <span class="rh-stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/orders.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Orders</div>
                        <div class="h3 fw-bold text-navy mb-0"><?= $kpis['total_orders'] ?></div>
                    </div>
                    <span class="rh-stat-icon bg-secondary-subtle text-navy"><i class="bi bi-receipt"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/analytics.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100 border-success-subtle">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Sales (Completed)</div>
                        <div class="h3 fw-bold text-success mb-0"><?= e(formatBDT($kpis['completed_sales'])) ?></div>
                    </div>
                    <span class="rh-stat-icon bg-success-subtle text-success"><i class="bi bi-cash-coin"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/inventory.php?stock=low_stock')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100 border-warning-subtle">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Low-Stock Products (&le;<?= LOW_STOCK_THRESHOLD ?>)</div>
                        <div class="h3 fw-bold text-warning-emphasis mb-0"><?= $kpis['low_stock'] ?></div>
                    </div>
                    <span class="rh-stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/inventory.php?stock=out_of_stock')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100 border-danger-subtle">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Out-of-Stock Products</div>
                        <div class="h3 fw-bold text-danger mb-0"><?= $kpis['out_of_stock'] ?></div>
                    </div>
                    <span class="rh-stat-icon bg-danger-subtle text-danger"><i class="bi bi-x-octagon"></i></span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?= e(url('admin/analytics.php')) ?>" class="text-decoration-none">
            <div class="rh-stat-card h-100 bg-navy text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-white-50">Detailed Reports</div>
                        <div class="h5 fw-bold mb-0">View Analytics <i class="bi bi-arrow-right ms-1 text-accent"></i></div>
                    </div>
                    <span class="rh-stat-icon bg-white bg-opacity-10 text-accent"><i class="bi bi-bar-chart-line"></i></span>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Dashboard Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="rh-table-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold text-navy mb-0">Monthly Sales Overview (৳ BDT)</h2>
                    <small class="text-muted">Revenue from Completed orders only</small>
                </div>
                <a href="<?= e(url('admin/analytics.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">Full Analytics</a>
            </div>
            <?php if (empty($monthLabels)): ?>
                <div class="text-center text-muted py-5 small">No order history available yet to plot monthly sales.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="dashMonthlySalesChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h2 class="h6 fw-bold text-navy mb-0">Order Status Distribution</h2>
                <small class="text-muted">All recorded orders by status</small>
            </div>
            <?php if (!$hasOrders): ?>
                <div class="text-center text-muted py-5 small">No orders placed yet.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="dashOrderStatusChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Orders & Best-Selling Products Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="rh-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 fw-bold text-navy mb-0">Recent Orders</h2>
                <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">All Orders</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Order</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total (BDT)</th>
                            <th>Status</th>
                            <th class="text-end pe-4">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No orders recorded yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-navy">#<?= (int) $ord['order_id'] ?></td>
                                    <td class="fw-medium"><?= e($ord['customer_name']) ?></td>
                                    <td class="text-muted"><?= e(date('M d, Y', strtotime($ord['order_date']))) ?></td>
                                    <td class="fw-bold text-navy"><?= e(formatBDT($ord['total_amount'])) ?></td>
                                    <td>
                                        <span class="badge <?= e(getOrderStatusBadge($ord['order_status'])) ?> rounded-pill">
                                            <?= e($ord['order_status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="<?= e(url('admin/order-details.php?id=' . (int) $ord['order_id'])) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-2 py-0">
                                            Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="rh-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <div>
                    <h2 class="h6 fw-bold text-navy mb-0">Best-Selling Products</h2>
                    <small class="text-muted">Ranked by units sold (Completed orders only)</small>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Completed</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Product</th>
                            <th class="text-center">Units</th>
                            <th class="text-end pe-4">Sales (BDT)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bestSellers)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No completed product sales yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bestSellers as $idx => $item): ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-navy border me-1">#<?= $idx + 1 ?></span>
                                        <span class="fw-semibold text-navy"><?= e($item['product_name']) ?></span>
                                    </td>
                                    <td class="text-center fw-bold"><?= (int) $item['units_sold'] ?></td>
                                    <td class="text-end pe-4 fw-bold text-accent"><?= e(formatBDT($item['total_revenue'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Low-Stock & Out-of-Stock Alerts Row -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="rh-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-warning-subtle">
                <div>
                    <h2 class="h6 fw-bold text-warning-emphasis mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i> Low-Stock Alerts (1–<?= LOW_STOCK_THRESHOLD ?> Units)
                    </h2>
                </div>
                <a href="<?= e(url('admin/inventory.php?stock=low_stock')) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">Manage Inventory</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Product</th>
                            <th>Category</th>
                            <th class="text-center">Stock</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStockList)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No low-stock products right now.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lowStockList as $lp): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-navy"><?= e($lp['product_name']) ?></td>
                                    <td class="text-muted"><?= e($lp['category_name']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-warning text-dark rounded-pill"><?= (int) $lp['stock_quantity'] ?> left</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="<?= e(url('admin/inventory.php?stock=low_stock')) ?>" class="btn btn-sm btn-outline-navy rounded-pill px-2 py-0">Restock</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="rh-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-danger-subtle">
                <div>
                    <h2 class="h6 fw-bold text-danger mb-0">
                        <i class="bi bi-x-octagon me-1"></i> Out-of-Stock Products (0 Units)
                    </h2>
                </div>
                <a href="<?= e(url('admin/inventory.php?stock=out_of_stock')) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">Restock Now</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Product</th>
                            <th>Category</th>
                            <th class="text-end">Price (BDT)</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($outStockList)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No out-of-stock products right now.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($outStockList as $op): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-navy"><?= e($op['product_name']) ?></td>
                                    <td class="text-muted"><?= e($op['category_name']) ?></td>
                                    <td class="text-end fw-semibold"><?= e(formatBDT($op['price'])) ?></td>
                                    <td class="text-end pe-4">
                                        <a href="<?= e(url('admin/inventory.php?stock=out_of_stock')) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0">Update Stock</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const monthLabels = <?= json_encode($monthLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const monthSales  = <?= json_encode($monthSales, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const statusLabels = <?= json_encode($statusLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const statusCounts = <?= json_encode($statusCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    const salesCanvas = document.getElementById('dashMonthlySalesChart');
    if (salesCanvas && monthLabels.length > 0) {
        new Chart(salesCanvas, {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Completed Sales (৳ BDT)',
                    data: monthSales,
                    borderColor: '#0f2942',
                    backgroundColor: 'rgba(15, 41, 66, 0.12)',
                    pointBackgroundColor: '#f97316',
                    pointRadius: 5,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.dataset.label + ': ' + window.rhFormatBDT(ctx.parsed.y)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (val) => window.rhFormatBDT(val) }
                    }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('dashOrderStatusChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusCounts,
                    backgroundColor: ['#f59e0b', '#0ea5e9', '#16a34a', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});
</script>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
