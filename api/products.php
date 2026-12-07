<?php
/**
 * RetailHub - Public Products JSON API Endpoint
 * Returns active catalog products from MySQL (PDO) with search, filtering, and pagination.
 */
define('JSON_API_REQUEST', true);
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=UTF-8');

/**
 * Send a JSON response and terminate execution cleanly.
 */
function sendJsonResponse(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    sendJsonResponse(405, [
        'success' => false,
        'error'   => 'Method not allowed. Only GET requests are supported.',
    ]);
}

// Validate query parameters
$search         = trim((string) ($_GET['search'] ?? ''));
$categoryRaw    = trim((string) ($_GET['category'] ?? ''));
$availability   = trim((string) ($_GET['availability'] ?? 'all'));
$sort           = trim((string) ($_GET['sort'] ?? 'newest'));
$minPriceRaw    = trim((string) ($_GET['min_price'] ?? ''));
$maxPriceRaw    = trim((string) ($_GET['max_price'] ?? ''));
$pageRaw        = trim((string) ($_GET['page'] ?? '1'));
$perPageRaw     = trim((string) ($_GET['per_page'] ?? '12'));

$categoryId = 0;
if ($categoryRaw !== '') {
    if (!ctype_digit($categoryRaw) || (int) $categoryRaw < 0) {
        sendJsonResponse(400, ['success' => false, 'error' => 'Invalid category parameter.']);
    }
    $categoryId = (int) $categoryRaw;
}

if (!in_array($availability, ['all', 'in_stock', 'low_stock'], true)) {
    sendJsonResponse(400, ['success' => false, 'error' => 'Invalid availability filter.']);
}

if (!in_array($sort, ['newest', 'popular', 'price_asc', 'price_desc', 'name_asc'], true)) {
    sendJsonResponse(400, ['success' => false, 'error' => 'Invalid sort option.']);
}

$minPrice = null;
if ($minPriceRaw !== '') {
    if (!is_numeric($minPriceRaw) || (float) $minPriceRaw < 0) {
        sendJsonResponse(400, ['success' => false, 'error' => 'Minimum price must be 0 or greater.']);
    }
    $minPrice = (float) $minPriceRaw;
}

$maxPrice = null;
if ($maxPriceRaw !== '') {
    if (!is_numeric($maxPriceRaw) || (float) $maxPriceRaw < 0) {
        sendJsonResponse(400, ['success' => false, 'error' => 'Maximum price must be 0 or greater.']);
    }
    $maxPrice = (float) $maxPriceRaw;
}

if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    sendJsonResponse(400, ['success' => false, 'error' => 'Minimum price cannot exceed maximum price.']);
}

$page = ctype_digit($pageRaw) && (int) $pageRaw > 0 ? (int) $pageRaw : 1;
$perPage = ctype_digit($perPageRaw) && (int) $perPageRaw > 0 ? min(48, (int) $perPageRaw) : 12;

try {
    $result = fetchShopProducts($pdo, [
        'search'       => $search,
        'category'     => $categoryId,
        'availability' => $availability,
        'sort'         => $sort,
        'min_price'    => $minPrice,
        'max_price'    => $maxPrice,
        'page'         => $page,
        'per_page'     => $perPage,
    ]);

    // Map only safe public fields (never expose internal/sensitive data)
    $items = [];
    foreach ($result['products'] as $row) {
        $stockQty = (int) $row['stock_quantity'];
        $items[] = [
            'product_id'        => (int) $row['product_id'],
            'category_id'       => (int) $row['category_id'],
            'category_name'     => (string) $row['category_name'],
            'product_name'      => (string) $row['product_name'],
            'description_short' => truncateText($row['description'], 75),
            'price'             => (float) $row['price'],
            'price_formatted'   => formatBDT($row['price']),
            'stock_quantity'    => $stockQty,
            'stock_status'      => getStockStatus($stockQty),
            'image_url'         => productImageUrl($row['image'] ?? null),
            'details_url'       => url('product-details.php?id=' . (int) $row['product_id']),
            'category_url'      => url('shop.php?category=' . (int) $row['category_id']),
        ];
    }

    sendJsonResponse(200, [
        'success'     => true,
        'currency'    => CURRENCY_CODE,
        'total'       => $result['total'],
        'page'        => $result['page'],
        'per_page'    => $result['per_page'],
        'total_pages' => $result['total_pages'],
        'products'    => $items,
    ]);
} catch (Throwable $e) {
    sendJsonResponse(500, [
        'success' => false,
        'error'   => 'Unable to load products right now. Please try again shortly.',
    ]);
}
