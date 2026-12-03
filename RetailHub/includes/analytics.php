<?php
/**
 * RetailHub - Admin Dashboard & Analytics Queries
 * All monetary metrics report Completed orders only in Bangladeshi Taka (৳ BDT).
 */

/**
 * Fetch all 7+ core dashboard KPI metrics from MySQL.
 */
function getAdminDashboardKpis(PDO $pdo): array
{
    $threshold = LOW_STOCK_THRESHOLD;

    $prodStatsStmt = $pdo->prepare(
        'SELECT
            COUNT(*) AS total_products,
            SUM(CASE WHEN stock_quantity > ? THEN 1 ELSE 0 END) AS healthy_stock,
            SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= ? THEN 1 ELSE 0 END) AS low_stock,
            SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END) AS out_of_stock
         FROM products'
    );
    $prodStatsStmt->execute([$threshold, $threshold]);
    $prodStats = $prodStatsStmt->fetch() ?: [];

    $totalCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $totalCustomers  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

    $orderStats = $pdo->query(
        "SELECT
            COUNT(*) AS total_orders,
            SUM(CASE WHEN order_status = 'Completed' THEN 1 ELSE 0 END) AS completed_orders,
            COALESCE(SUM(CASE WHEN order_status = 'Completed' THEN total_amount ELSE 0 END), 0) AS completed_sales
         FROM orders"
    )->fetch() ?: [];

    $completedCount = (int) ($orderStats['completed_orders'] ?? 0);
    $completedSales = (float) ($orderStats['completed_sales'] ?? 0);

    return [
        'total_products'   => (int) ($prodStats['total_products'] ?? 0),
        'healthy_stock'    => (int) ($prodStats['healthy_stock'] ?? 0),
        'low_stock'        => (int) ($prodStats['low_stock'] ?? 0),
        'out_of_stock'     => (int) ($prodStats['out_of_stock'] ?? 0),
        'total_categories' => $totalCategories,
        'total_customers'  => $totalCustomers,
        'total_orders'     => (int) ($orderStats['total_orders'] ?? 0),
        'completed_orders' => $completedCount,
        'completed_sales'  => $completedSales,
        'avg_order_value'  => $completedCount > 0 ? round($completedSales / $completedCount, 2) : 0.0,
    ];
}

/**
 * Fetch available order years for safe analytics filtering.
 */
function getOrderYears(PDO $pdo): array
{
    return $pdo->query('SELECT DISTINCT YEAR(order_date) AS yr FROM orders ORDER BY yr DESC')->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Monthly Completed Sales (BDT) and Monthly Order Counts.
 */
function getMonthlySalesAndOrders(PDO $pdo, ?int $year = null): array
{
    $where  = '';
    $params = [];

    if ($year !== null && $year > 0) {
        $where    = 'WHERE YEAR(order_date) = ?';
        $params[] = $year;
    }

    $sql = "SELECT
                DATE_FORMAT(order_date, '%Y-%m') AS month_key,
                DATE_FORMAT(order_date, '%b %Y') AS month_label,
                COALESCE(SUM(CASE WHEN order_status = 'Completed' THEN total_amount ELSE 0 END), 0) AS completed_sales,
                COUNT(*) AS total_orders,
                SUM(CASE WHEN order_status = 'Completed' THEN 1 ELSE 0 END) AS completed_orders
            FROM orders
            {$where}
            GROUP BY month_key, month_label
            ORDER BY month_key ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Order counts grouped by Order Status.
 */
function getOrderStatusDistribution(PDO $pdo, ?int $year = null): array
{
    $where  = '';
    $params = [];

    if ($year !== null && $year > 0) {
        $where    = 'WHERE YEAR(order_date) = ?';
        $params[] = $year;
    }

    $stmt = $pdo->prepare("SELECT order_status, COUNT(*) AS cnt FROM orders {$where} GROUP BY order_status");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $ordered = [];
    foreach (['Pending', 'Processing', 'Completed', 'Cancelled'] as $status) {
        $ordered[$status] = (int) ($rows[$status] ?? 0);
    }
    return $ordered;
}

/**
 * Top selling products ranked by units sold across Completed orders only.
 */
function getBestSellingProducts(PDO $pdo, int $limit = 5, ?int $year = null): array
{
    $where  = ["o.order_status = 'Completed'"];
    $params = [];

    if ($year !== null && $year > 0) {
        $where[]  = 'YEAR(o.order_date) = ?';
        $params[] = $year;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $sql = "SELECT
                oi.product_id,
                oi.product_name,
                SUM(oi.quantity) AS units_sold,
                SUM(oi.subtotal) AS total_revenue
            FROM order_items oi
            INNER JOIN orders o ON o.order_id = oi.order_id
            {$whereSql}
            GROUP BY oi.product_id, oi.product_name
            ORDER BY units_sold DESC, total_revenue DESC
            LIMIT ?";

    $stmt = $pdo->prepare($sql);
    $idx  = 1;
    foreach ($params as $val) {
        $stmt->bindValue($idx++, $val);
    }
    $stmt->bindValue($idx, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Completed Sales revenue grouped by Category (derived subquery avoids counting non-Completed items).
 */
function getSalesByCategory(PDO $pdo, ?int $year = null): array
{
    $where  = ["o.order_status = 'Completed'"];
    $params = [];

    if ($year !== null && $year > 0) {
        $where[]  = 'YEAR(o.order_date) = ?';
        $params[] = $year;
    }

    $whereSql = implode(' AND ', $where);

    $sql = "SELECT
                c.category_id,
                c.category_name,
                COALESCE(cat_sales.category_sales, 0) AS category_sales,
                COALESCE(cat_sales.units_sold, 0) AS units_sold
            FROM categories c
            LEFT JOIN (
                SELECT p.category_id, SUM(oi.subtotal) AS category_sales, SUM(oi.quantity) AS units_sold
                FROM order_items oi
                INNER JOIN orders o ON o.order_id = oi.order_id
                INNER JOIN products p ON p.product_id = oi.product_id
                WHERE {$whereSql}
                GROUP BY p.category_id
            ) cat_sales ON cat_sales.category_id = c.category_id
            ORDER BY category_sales DESC, c.category_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Latest orders for the dashboard table.
 */
function getRecentOrders(PDO $pdo, int $limit = 8): array
{
    $stmt = $pdo->prepare(
        'SELECT order_id, customer_name, total_amount, order_status, order_date
         FROM orders
         ORDER BY order_date DESC, order_id DESC
         LIMIT ?'
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Separate lists of Low-Stock (1..10) and Out-of-Stock (0) products.
 */
function getStockAlertLists(PDO $pdo): array
{
    $lowStmt = $pdo->prepare(
        'SELECT p.product_id, p.product_name, p.stock_quantity, p.price, c.category_name
         FROM products p
         INNER JOIN categories c ON c.category_id = p.category_id
         WHERE p.stock_quantity > 0 AND p.stock_quantity <= ?
         ORDER BY p.stock_quantity ASC, p.product_name ASC'
    );
    $lowStmt->execute([LOW_STOCK_THRESHOLD]);

    $outStmt = $pdo->query(
        'SELECT p.product_id, p.product_name, p.stock_quantity, p.price, c.category_name
         FROM products p
         INNER JOIN categories c ON c.category_id = p.category_id
         WHERE p.stock_quantity <= 0
         ORDER BY p.product_name ASC'
    );

    return [
        'low_stock'    => $lowStmt->fetchAll(),
        'out_of_stock' => $outStmt->fetchAll(),
    ];
}
