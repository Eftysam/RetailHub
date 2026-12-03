<?php
/**
 * RetailHub - Admin Business & Sales Analytics (Chart.js + Real MySQL Data)
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/analytics.php';

$pageTitle   = 'Sales Analytics';
$loadChartJs = true;
require __DIR__ . '/../includes/admin-header.php';

$availableYears = getOrderYears($pdo);
$selectedYear   = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: null;
if ($selectedYear !== null && !in_array($selectedYear, array_map('intval', $availableYears), true)) {
    $selectedYear = null;
}

$kpis        = getAdminDashboardKpis($pdo);
$monthlyRows = getMonthlySalesAndOrders($pdo, $selectedYear);
$statusDist  = getOrderStatusDistribution($pdo, $selectedYear);
$bestSellers = getBestSellingProducts($pdo, 5, $selectedYear);
$catSales    = getSalesByCategory($pdo, $selectedYear);

// Period-specific summary totals from monthly query
$periodCompletedSales  = array_sum(array_map(static fn ($r) => (float) $r['completed_sales'], $monthlyRows));
$periodTotalOrders     = array_sum(array_map(static fn ($r) => (int) $r['total_orders'], $monthlyRows));
$periodCompletedOrders = array_sum(array_map(static fn ($r) => (int) $r['completed_orders'], $monthlyRows));
$periodAvgOrderValue   = $periodCompletedOrders > 0 ? round($periodCompletedSales / $periodCompletedOrders, 2) : 0.0;

// Chart data arrays
$monthLabels     = array_column($monthlyRows, 'month_label');
$monthSales      = array_map(static fn ($r) => (float) $r['completed_sales'], $monthlyRows);
$monthTotalOrds  = array_map(static fn ($r) => (int) $r['total_orders'], $monthlyRows);
$monthCompOrds   = array_map(static fn ($r) => (int) $r['completed_orders'], $monthlyRows);

$statusLabels    = array_keys($statusDist);
$statusCounts    = array_values($statusDist);

$bestLabels      = array_column($bestSellers, 'product_name');
$bestUnits       = array_map(static fn ($r) => (int) $r['units_sold'], $bestSellers);

$catLabels       = array_column($catSales, 'category_name');
$catRevenues     = array_map(static fn ($r) => (float) $r['category_sales'], $catSales);
$hasCatRevenue   = array_sum($catRevenues) > 0;

$invLabels       = ['Healthy (>' . LOW_STOCK_THRESHOLD . ')', 'Low Stock (1-' . LOW_STOCK_THRESHOLD . ')', 'Out of Stock (0)'];
$invCounts       = [$kpis['healthy_stock'], $kpis['low_stock'], $kpis['out_of_stock']];
$hasProducts     = array_sum($invCounts) > 0;
?>

<!-- Filter Header -->
<div class="rh-table-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="h5 fw-bold text-navy mb-0">Business &amp; Sales Analytics</h2>
            <small class="text-muted">
                All monetary charts track <strong>Completed orders only</strong> in Bangladeshi Taka (৳ BDT).
                Pending, Processing, and Cancelled orders are excluded from sales totals.
            </small>
        </div>

        <form action="<?= e(url('admin/analytics.php')) ?>" method="GET" class="d-flex align-items-center gap-2">
            <label for="yearFilter" class="small fw-semibold text-navy mb-0 text-nowrap">Period:</label>
            <select id="yearFilter" name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Years</option>
                <?php foreach ($availableYears as $yr): ?>
                    <option value="<?= (int) $yr ?>" <?= $selectedYear === (int) $yr ? 'selected' : '' ?>>
                        Year <?= (int) $yr ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($selectedYear !== null): ?>
                <a href="<?= e(url('admin/analytics.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Period KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="rh-stat-card">
            <div class="text-muted small">Completed Sales (৳ BDT)</div>
            <div class="h3 fw-bold text-success mb-0"><?= e(formatBDT($periodCompletedSales, true)) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rh-stat-card">
            <div class="text-muted small">Completed Orders</div>
            <div class="h3 fw-bold text-navy mb-0"><?= $periodCompletedOrders ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rh-stat-card">
            <div class="text-muted small">Total Recorded Orders</div>
            <div class="h3 fw-bold text-navy mb-0"><?= $periodTotalOrders ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="rh-stat-card">
            <div class="text-muted small">Avg. Completed Order Value</div>
            <div class="h3 fw-bold text-accent mb-0"><?= e(formatBDT($periodAvgOrderValue, true)) ?></div>
        </div>
    </div>
</div>

<!-- Row 1: Monthly Sales Trend + Monthly Order Count -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h3 class="h6 fw-bold text-navy mb-0">1. Monthly Sales Trend (৳ BDT)</h3>
                <small class="text-muted">Completed orders only</small>
            </div>
            <?php if (empty($monthLabels)): ?>
                <div class="text-center text-muted py-5 small">No monthly sales data for the selected period.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="chartMonthlySales"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h3 class="h6 fw-bold text-navy mb-0">2. Monthly Order Count</h3>
                <small class="text-muted">Total orders vs Completed orders per month</small>
            </div>
            <?php if (empty($monthLabels)): ?>
                <div class="text-center text-muted py-5 small">No monthly order data for the selected period.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="chartMonthlyOrders"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Row 2: Order Status Distribution + Best-Selling Products -->
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h3 class="h6 fw-bold text-navy mb-0">3. Order Status Distribution</h3>
                <small class="text-muted">Pending, Processing, Completed &amp; Cancelled</small>
            </div>
            <?php if (array_sum($statusCounts) === 0): ?>
                <div class="text-center text-muted py-5 small">No orders available for this period.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="chartOrderStatus"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h3 class="h6 fw-bold text-navy mb-0">4. Best-Selling Products (Top 5)</h3>
                <small class="text-muted">Ranked by units sold in Completed orders only</small>
            </div>
            <?php if (empty($bestSellers)): ?>
                <div class="text-center text-muted py-5 small">No completed product sales recorded yet.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="chartBestSellers"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Row 3: Sales by Category + Inventory Stock Status -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h3 class="h6 fw-bold text-navy mb-0">5. Sales by Category (৳ BDT)</h3>
                <small class="text-muted">Completed order revenue per category</small>
            </div>
            <?php if (!$hasCatRevenue): ?>
                <div class="text-center text-muted py-5 small">No completed category sales recorded for this period.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="chartCategorySales"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="rh-table-card p-4 h-100">
            <div class="mb-3">
                <h3 class="h6 fw-bold text-navy mb-0">6. Inventory Stock Status</h3>
                <small class="text-muted">Current live stock distribution across all products</small>
            </div>
            <?php if (!$hasProducts): ?>
                <div class="text-center text-muted py-5 small">No products found in inventory.</div>
            <?php else: ?>
                <div style="height: 280px;">
                    <canvas id="chartInventoryStatus"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Category Revenue Summary Table -->
<div class="rh-table-card">
    <div class="p-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold text-navy mb-0">Category Sales Breakdown (Completed Orders)</h3>
        <span class="badge bg-light text-navy border">Currency: ৳ BDT</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Category</th>
                    <th class="text-center">Units Sold</th>
                    <th class="text-end pe-4">Sales Revenue (BDT)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($catSales)): ?>
                    <tr>
                        <td colspan="3" class="text-center py-4 text-muted">No categories available.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($catSales as $cs): ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-navy"><?= e($cs['category_name']) ?></td>
                            <td class="text-center"><?= (int) $cs['units_sold'] ?></td>
                            <td class="text-end pe-4 fw-bold text-navy"><?= e(formatBDT($cs['category_sales'], true)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const flags = {
        monthLabels: <?= json_encode($monthLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        monthSales: <?= json_encode($monthSales, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        monthTotalOrds: <?= json_encode($monthTotalOrds, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        monthCompOrds: <?= json_encode($monthCompOrds, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        statusLabels: <?= json_encode($statusLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        statusCounts: <?= json_encode($statusCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        bestLabels: <?= json_encode($bestLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        bestUnits: <?= json_encode($bestUnits, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        catLabels: <?= json_encode($catLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        catRevenues: <?= json_encode($catRevenues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        invLabels: <?= json_encode($invLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        invCounts: <?= json_encode($invCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };

    const elSales = document.getElementById('chartMonthlySales');
    if (elSales) {
        new Chart(elSales, {
            type: 'line',
            data: {
                labels: flags.monthLabels,
                datasets: [{
                    label: 'Completed Sales (৳ BDT)',
                    data: flags.monthSales,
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
                    y: { beginAtZero: true, ticks: { callback: (v) => window.rhFormatBDT(v) } }
                }
            }
        });
    }

    const elOrders = document.getElementById('chartMonthlyOrders');
    if (elOrders) {
        new Chart(elOrders, {
            type: 'bar',
            data: {
                labels: flags.monthLabels,
                datasets: [
                    {
                        label: 'Total Orders',
                        data: flags.monthTotalOrds,
                        backgroundColor: '#0f2942',
                        borderRadius: 6
                    },
                    {
                        label: 'Completed Orders',
                        data: flags.monthCompOrds,
                        backgroundColor: '#f97316',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }

    const elStatus = document.getElementById('chartOrderStatus');
    if (elStatus) {
        new Chart(elStatus, {
            type: 'doughnut',
            data: {
                labels: flags.statusLabels,
                datasets: [{
                    data: flags.statusCounts,
                    backgroundColor: ['#f59e0b', '#0ea5e9', '#16a34a', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    const elBest = document.getElementById('chartBestSellers');
    if (elBest) {
        new Chart(elBest, {
            type: 'bar',
            data: {
                labels: flags.bestLabels,
                datasets: [{
                    label: 'Units Sold',
                    data: flags.bestUnits,
                    backgroundColor: '#0f2942',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    const elCat = document.getElementById('chartCategorySales');
    if (elCat) {
        new Chart(elCat, {
            type: 'bar',
            data: {
                labels: flags.catLabels,
                datasets: [{
                    label: 'Category Sales (৳ BDT)',
                    data: flags.catRevenues,
                    backgroundColor: '#f97316',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => 'Sales: ' + window.rhFormatBDT(ctx.parsed.y)
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: (v) => window.rhFormatBDT(v) } }
                }
            }
        });
    }

    const elInv = document.getElementById('chartInventoryStatus');
    if (elInv) {
        new Chart(elInv, {
            type: 'pie',
            data: {
                labels: flags.invLabels,
                datasets: [{
                    data: flags.invCounts,
                    backgroundColor: ['#16a34a', '#f59e0b', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
