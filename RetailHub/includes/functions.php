<?php
/**
 * RetailHub - Reusable Helper Functions
 */

/**
 * Safely escape output for HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Build an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return BASE_URL !== '' ? BASE_URL . '/' : '/';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $cleanPath;
}

/**
 * Redirect to a local path and halt execution.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? $path
        : url($path);

    header('Location: ' . $target);
    exit;
}

/**
 * Format numeric amounts in Bangladeshi Taka (৳ BDT).
 */
function formatBDT(float|int|string $amount, bool $showDecimals = false): string
{
    $num = (float) $amount;
    $decimals = $showDecimals ? 2 : 0;

    // Show decimals automatically if fractional paisa exist
    if (!$showDecimals && abs($num - round($num)) > 0.001) {
        $decimals = 2;
    }

    return CURRENCY_SYMBOL . number_format($num, $decimals, '.', ',');
}

/**
 * Determine inventory stock status label and Bootstrap badge style.
 *
 * @return array{label: string, badge: string, text_class: string}
 */
function getStockStatus(int $stockQuantity): array
{
    if ($stockQuantity <= 0) {
        return [
            'label'      => 'Out of Stock',
            'badge'      => 'danger',
            'text_class' => 'text-danger',
        ];
    }

    if ($stockQuantity <= LOW_STOCK_THRESHOLD) {
        return [
            'label'      => 'Low Stock',
            'badge'      => 'warning text-dark',
            'text_class' => 'text-warning-emphasis',
        ];
    }

    return [
        'label'      => 'In Stock',
        'badge'      => 'success',
        'text_class' => 'text-success',
    ];
}

/**
 * Return Bootstrap badge class for an order status.
 */
function getOrderStatusBadge(string $status): string
{
    return match ($status) {
        'Completed'  => 'bg-success-subtle text-success border border-success-subtle',
        'Processing' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        'Pending'    => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Cancelled'  => 'bg-danger-subtle text-danger border border-danger-subtle',
        default      => 'bg-secondary-subtle text-secondary',
    };
}

/**
 * Resolve product image URL safely with fallback placeholder.
 */
function productImageUrl(?string $imagePath): string
{
    if (!empty($imagePath)) {
        $relative = ltrim(str_replace('\\', '/', $imagePath), '/');
        $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($fullPath)) {
            return url($relative);
        }
    }

    return url('assets/images/products/placeholder.svg');
}

/**
 * Fetch all categories sorted alphabetically.
 */
function getAllCategories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT category_id, category_name, description FROM categories ORDER BY category_name ASC');
    return $stmt->fetchAll();
}

/**
 * Count total item quantities in the logged-in customer's cart.
 */
function getCartItemCount(PDO $pdo, ?int $userId): int
{
    if (!$userId) {
        return 0;
    }

    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(ci.quantity), 0)
         FROM cart c
         INNER JOIN cart_items ci ON ci.cart_id = c.cart_id
         WHERE c.user_id = ?'
    );
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Count total items in the logged-in customer's wishlist.
 */
function getWishlistCount(PDO $pdo, ?int $userId): int
{
    if (!$userId) {
        return 0;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Truncate text cleanly for product cards.
 */
function truncateText(?string $text, int $limit = 90): string
{
    $clean = trim((string) $text);
    if (mb_strlen($clean) <= $limit) {
        return $clean;
    }
    return rtrim(mb_substr($clean, 0, $limit - 3)) . '...';
}

/**
 * Validate and store an uploaded product image safely inside assets/uploads/.
 * Only allows real JPG, PNG, WebP, and GIF images up to 2 MB.
 *
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function handleProductImageUpload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Image upload failed. Please try again.'];
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxSize) {
        return ['ok' => false, 'path' => null, 'error' => 'Image file size must be under 2 MB.'];
    }

    $tmpName = $file['tmp_name'] ?? '';
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'path' => null, 'error' => 'Invalid uploaded file source.'];
    }

    // Inspect actual MIME type from file contents (not client extension)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpName);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Only JPG, PNG, WebP, and GIF images are allowed.'];
    }

    // Verify image dimensions/headers to block disguised scripts
    if (@getimagesize($tmpName) === false) {
        return ['ok' => false, 'path' => null, 'error' => 'Uploaded file is not a valid image.'];
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $filename = 'prod_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
    $destPath = UPLOAD_PATH . $filename;

    if (!move_uploaded_file($tmpName, $destPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Failed to save uploaded image to server.'];
    }

    return [
        'ok'    => true,
        'path'  => 'assets/uploads/' . $filename,
        'error' => null,
    ];
}

/**
 * Safely delete a user-uploaded image stored inside assets/uploads/.
 * Sample assets under assets/images/ are intentionally left untouched.
 */
function deleteUploadedProductImage(?string $imagePath): void
{
    if (empty($imagePath)) {
        return;
    }

    $normalized = ltrim(str_replace('\\', '/', $imagePath), '/');
    if (!str_starts_with($normalized, 'assets/uploads/')) {
        return;
    }

    $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Validate product form fields for both Add and Edit product pages.
 *
 * @return array{data: array, errors: array}
 */
function validateProductInput(PDO $pdo, array $input): array
{
    $data = [
        'product_name'   => trim($input['product_name'] ?? ''),
        'category_id'    => filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT) ?: 0,
        'description'    => trim($input['description'] ?? ''),
        'price_raw'      => trim($input['price'] ?? ''),
        'stock_raw'      => trim($input['stock_quantity'] ?? ''),
        'status'         => $input['status'] ?? 'active',
        'price'          => 0.0,
        'stock_quantity' => 0,
    ];

    $errors = [];

    if ($data['product_name'] === '' || mb_strlen($data['product_name']) < 2 || mb_strlen($data['product_name']) > 150) {
        $errors['product_name'] = 'Product name must be between 2 and 150 characters.';
    }

    if ($data['category_id'] <= 0) {
        $errors['category_id'] = 'Please select a valid category.';
    } else {
        $catStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_id = ?');
        $catStmt->execute([$data['category_id']]);
        if ((int) $catStmt->fetchColumn() === 0) {
            $errors['category_id'] = 'Selected category does not exist.';
        }
    }

    if ($data['description'] === '' || mb_strlen($data['description']) < 5) {
        $errors['description'] = 'Please provide a product description (at least 5 characters).';
    }

    if (!is_numeric($data['price_raw']) || (float) $data['price_raw'] <= 0) {
        $errors['price'] = 'Price must be a valid amount greater than ৳0.';
    } else {
        $data['price'] = round((float) $data['price_raw'], 2);
    }

    if ($data['stock_raw'] === '' || filter_var($data['stock_raw'], FILTER_VALIDATE_INT) === false || (int) $data['stock_raw'] < 0) {
        $errors['stock_quantity'] = 'Stock quantity must be 0 or a positive whole number.';
    } else {
        $data['stock_quantity'] = (int) $data['stock_raw'];
    }

    if (!in_array($data['status'], ['active', 'inactive'], true)) {
        $errors['status'] = 'Please select a valid product status.';
    }

    return ['data' => $data, 'errors' => $errors];
}

/**
 * Retrieve existing cart_id for a customer or create one.
 */
function getOrCreateCartId(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT cart_id FROM cart WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $cartId = $stmt->fetchColumn();

    if ($cartId !== false) {
        return (int) $cartId;
    }

    $ins = $pdo->prepare('INSERT INTO cart (user_id) VALUES (?)');
    $ins->execute([$userId]);
    return (int) $pdo->lastInsertId();
}

/**
 * Fetch all cart items for a customer with live product details & subtotals.
 */
function getCustomerCartItems(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT ci.cart_item_id, ci.cart_id, ci.product_id, ci.quantity,
                p.product_name, p.price, p.stock_quantity, p.image, p.status,
                c.category_id, c.category_name,
                (p.price * ci.quantity) AS subtotal
         FROM cart ct
         INNER JOIN cart_items ci ON ci.cart_id = ct.cart_id
         INNER JOIN products p ON p.product_id = ci.product_id
         INNER JOIN categories c ON c.category_id = p.category_id
         WHERE ct.user_id = ?
         ORDER BY ci.cart_item_id DESC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Safely add a quantity of a product into the customer's database cart.
 * Prevents duplicate cart_items rows and validates live stock on the server.
 *
 * @return array{ok: bool, message: string}
 */
function addProductToCart(PDO $pdo, int $userId, int $productId, int $quantity = 1): array
{
    if ($productId <= 0 || $quantity <= 0) {
        return ['ok' => false, 'message' => 'Invalid product or quantity requested.'];
    }

    $prodStmt = $pdo->prepare(
        'SELECT product_id, product_name, stock_quantity, status
         FROM products
         WHERE product_id = ?
         LIMIT 1'
    );
    $prodStmt->execute([$productId]);
    $product = $prodStmt->fetch();

    if (!$product || $product['status'] !== 'active') {
        return ['ok' => false, 'message' => 'This product is unavailable.'];
    }

    $availableStock = (int) $product['stock_quantity'];
    if ($availableStock <= 0) {
        return ['ok' => false, 'message' => '"' . $product['product_name'] . '" is currently out of stock.'];
    }

    $cartId = getOrCreateCartId($pdo, $userId);

    $existingStmt = $pdo->prepare(
        'SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1'
    );
    $existingStmt->execute([$cartId, $productId]);
    $existing = $existingStmt->fetch();

    $newQty = $existing ? ((int) $existing['quantity'] + $quantity) : $quantity;

    if ($newQty > $availableStock) {
        return [
            'ok'      => false,
            'message' => 'Only ' . $availableStock . ' unit(s) of "' . $product['product_name'] . '" are available in stock.',
        ];
    }

    if ($existing) {
        $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');
        $upd->execute([$newQty, (int) $existing['cart_item_id']]);
    } else {
        $ins = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        $ins->execute([$cartId, $productId, $newQty]);
    }

    return ['ok' => true, 'message' => '"' . $product['product_name'] . '" added to your shopping cart.'];
}

/**
 * Safely update an order's status inside a PDO transaction.
 * Enforces valid transitions and restores deducted product stock at most once on cancellation.
 *
 * @return array{ok: bool, message: string, restored_units: int}
 */
function updateOrderStatusSafely(PDO $pdo, int $orderId, string $newStatus): array
{
    $validStatuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];
    if ($orderId <= 0 || !in_array($newStatus, $validStatuses, true)) {
        return ['ok' => false, 'message' => 'Invalid order ID or status requested.', 'restored_units' => 0];
    }

    $allowedTransitions = [
        'Pending'    => ['Processing', 'Completed', 'Cancelled'],
        'Processing' => ['Completed', 'Cancelled'],
        'Completed'  => [],
        'Cancelled'  => [],
    ];

    try {
        $pdo->beginTransaction();

        $ordStmt = $pdo->prepare(
            'SELECT order_id, order_status, payment_status, stock_deducted
             FROM orders
             WHERE order_id = ?
             FOR UPDATE'
        );
        $ordStmt->execute([$orderId]);
        $order = $ordStmt->fetch();

        if (!$order) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Order not found.', 'restored_units' => 0];
        }

        $currentStatus = $order['order_status'];
        if ($currentStatus === $newStatus) {
            $pdo->rollBack();
            return ['ok' => true, 'message' => "Order #{$orderId} is already {$newStatus}.", 'restored_units' => 0];
        }

        if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
            $pdo->rollBack();
            return [
                'ok'             => false,
                'message'        => "Cannot change order #{$orderId} from {$currentStatus} to {$newStatus}.",
                'restored_units' => 0,
            ];
        }

        $restoredUnits = 0;

        if ($newStatus === 'Cancelled') {
            // Restore stock strictly once, only if stock_deducted === 1
            if ((int) $order['stock_deducted'] === 1) {
                $itemsStmt = $pdo->prepare(
                    'SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL'
                );
                $itemsStmt->execute([$orderId]);
                $items = $itemsStmt->fetchAll();

                $restoreStmt = $pdo->prepare(
                    'UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ?'
                );

                foreach ($items as $item) {
                    $qty = (int) $item['quantity'];
                    if ($qty > 0) {
                        $restoreStmt->execute([$qty, (int) $item['product_id']]);
                        $restoredUnits += $qty;
                    }
                }
            }

            $updOrd = $pdo->prepare(
                "UPDATE orders
                 SET order_status = 'Cancelled', payment_status = 'Cancelled', stock_deducted = 0
                 WHERE order_id = ?"
            );
            $updOrd->execute([$orderId]);
        } elseif ($newStatus === 'Completed') {
            $updOrd = $pdo->prepare(
                "UPDATE orders
                 SET order_status = 'Completed', payment_status = 'Paid'
                 WHERE order_id = ?"
            );
            $updOrd->execute([$orderId]);
        } else {
            // Pending -> Processing
            $updOrd = $pdo->prepare(
                'UPDATE orders SET order_status = ? WHERE order_id = ?'
            );
            $updOrd->execute([$newStatus, $orderId]);
        }

        $pdo->commit();

        $msg = "Order #{$orderId} updated to {$newStatus}.";
        if ($newStatus === 'Cancelled' && $restoredUnits > 0) {
            $msg .= " Restored {$restoredUnits} unit(s) back to inventory.";
        }

        return ['ok' => true, 'message' => $msg, 'restored_units' => $restoredUnits];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Failed to update order status: ' . $e->getMessage(), 'restored_units' => 0];
    }
}




