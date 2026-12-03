<?php
/**
 * RetailHub - Database-Connected Shopping Cart
 */
require_once __DIR__ . '/includes/init.php';
requireCustomer();

$pageTitle = 'Shopping Cart';
$userId    = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('cart.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        $quantity  = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;

        $result = addProductToCart($pdo, $userId, $productId, $quantity);
        setFlash($result['ok'] ? 'success' : 'danger', $result['message']);
        redirect('cart.php');
    }

    if ($action === 'update_qty' || $action === 'increase' || $action === 'decrease') {
        $cartItemId = filter_input(INPUT_POST, 'cart_item_id', FILTER_VALIDATE_INT) ?: 0;

        // Verify ownership and fetch live product stock
        $itemStmt = $pdo->prepare(
            'SELECT ci.cart_item_id, ci.quantity, p.product_name, p.stock_quantity, p.status
             FROM cart_items ci
             INNER JOIN cart c ON c.cart_id = ci.cart_id
             INNER JOIN products p ON p.product_id = ci.product_id
             WHERE ci.cart_item_id = ? AND c.user_id = ?
             LIMIT 1'
        );
        $itemStmt->execute([$cartItemId, $userId]);
        $item = $itemStmt->fetch();

        if (!$item) {
            setFlash('danger', 'Cart item not found.');
            redirect('cart.php');
        }

        $newQty = match ($action) {
            'increase' => (int) $item['quantity'] + 1,
            'decrease' => (int) $item['quantity'] - 1,
            default    => (int) ($_POST['quantity'] ?? 0),
        };

        if ($newQty <= 0) {
            $delStmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ?');
            $delStmt->execute([$cartItemId]);
            setFlash('info', '"' . $item['product_name'] . '" removed from your cart.');
            redirect('cart.php');
        }

        if ($item['status'] !== 'active' || (int) $item['stock_quantity'] <= 0) {
            setFlash('danger', '"' . $item['product_name'] . '" is currently unavailable. Please remove it from your cart.');
            redirect('cart.php');
        }

        $available = (int) $item['stock_quantity'];
        if ($newQty > $available) {
            setFlash('warning', 'Only ' . $available . ' unit(s) of "' . $item['product_name'] . '" are available in stock.');
            redirect('cart.php');
        }

        $updStmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');
        $updStmt->execute([$newQty, $cartItemId]);
        setFlash('success', 'Quantity updated for "' . $item['product_name'] . '".');
        redirect('cart.php');
    }

    if ($action === 'remove') {
        $cartItemId = filter_input(INPUT_POST, 'cart_item_id', FILTER_VALIDATE_INT) ?: 0;
        $delStmt = $pdo->prepare(
            'DELETE ci FROM cart_items ci
             INNER JOIN cart c ON c.cart_id = ci.cart_id
             WHERE ci.cart_item_id = ? AND c.user_id = ?'
        );
        $delStmt->execute([$cartItemId, $userId]);

        if ($delStmt->rowCount() > 0) {
            setFlash('info', 'Item removed from your cart.');
        }
        redirect('cart.php');
    }

    if ($action === 'clear') {
        $clrStmt = $pdo->prepare(
            'DELETE ci FROM cart_items ci
             INNER JOIN cart c ON c.cart_id = ci.cart_id
             WHERE c.user_id = ?'
        );
        $clrStmt->execute([$userId]);
        setFlash('info', 'Your shopping cart has been cleared.');
        redirect('cart.php');
    }
}

$cartItems = getCustomerCartItems($pdo, $userId);
$subtotal  = 0.0;
$totalQty  = 0;
$hasStockIssue = false;

foreach ($cartItems as $item) {
    $subtotal += (float) $item['subtotal'];
    $totalQty += (int) $item['quantity'];

    if ($item['status'] !== 'active' || (int) $item['stock_quantity'] <= 0 || (int) $item['quantity'] > (int) $item['stock_quantity']) {
        $hasStockIssue = true;
    }
}

$grandTotal = $subtotal; // Free Cash on Delivery

require __DIR__ . '/includes/header.php';
?>

<section class="bg-white border-bottom py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Shopping Cart</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-navy mb-0">Shopping Cart (<?= $totalQty ?> item<?= $totalQty === 1 ? '' : 's' ?>)</h1>
        </div>
        <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3 align-self-start">
            <i class="bi bi-arrow-left me-1"></i> Continue Shopping
        </a>
    </div>
</section>

<section class="py-4 py-lg-5">
    <div class="container">
        <?php if (empty($cartItems)): ?>
            <div class="rh-card p-5 text-center mx-auto" style="max-width: 580px;">
                <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-cart-x"></i></div>
                <h2 class="h4 fw-bold text-navy mb-2">Your Cart is Empty</h2>
                <p class="text-muted small mb-4">Looks like you haven't added any products yet. Explore our latest catalog in Bangladeshi Taka (৳ BDT).</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent rounded-pill px-4">Start Shopping</a>
                    <a href="<?= e(url('wishlist.php')) ?>" class="btn btn-outline-navy rounded-pill px-4">View Wishlist</a>
                </div>
            </div>
        <?php else: ?>
            <?php if ($hasStockIssue): ?>
                <div class="alert alert-warning small mb-4">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    One or more items in your cart exceed available stock or are no longer available. Please update or remove them before checking out.
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Cart Items List -->
                <div class="col-lg-8">
                    <div class="rh-card overflow-hidden">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light small text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Product</th>
                                        <th>Price</th>
                                        <th style="min-width: 190px;">Quantity</th>
                                        <th>Subtotal</th>
                                        <th class="text-end pe-4">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item):
                                        $stockQty   = (int) $item['stock_quantity'];
                                        $qty        = (int) $item['quantity'];
                                        $isInactive = $item['status'] !== 'active';
                                        $itemIssue  = $isInactive || $stockQty <= 0 || $qty > $stockQty;
                                    ?>
                                        <tr class="<?= $itemIssue ? 'table-warning' : '' ?>">
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <a href="<?= e(url('product-details.php?id=' . (int) $item['product_id'])) ?>">
                                                        <img src="<?= e(productImageUrl($item['image'])) ?>" alt="<?= e($item['product_name']) ?>" class="rounded-3 border" style="width: 68px; height: 52px; object-fit: cover;">
                                                    </a>
                                                    <div>
                                                        <a href="<?= e(url('product-details.php?id=' . (int) $item['product_id'])) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                                            <?= e($item['product_name']) ?>
                                                        </a>
                                                        <small class="text-muted"><?= e($item['category_name']) ?></small>
                                                        <?php if ($isInactive || $stockQty <= 0): ?>
                                                            <div class="small text-danger fw-semibold mt-1">Out of Stock / Unavailable</div>
                                                        <?php elseif ($qty > $stockQty): ?>
                                                            <div class="small text-danger fw-semibold mt-1">Only <?= $stockQty ?> available</div>
                                                        <?php else: ?>
                                                            <div class="small text-success mt-1"><?= $stockQty ?> in stock</div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="fw-semibold text-navy text-nowrap"><?= e(formatBDT($item['price'])) ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1">
                                                    <form action="<?= e(url('cart.php')) ?>" method="POST" class="d-inline">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="decrease">
                                                        <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                                        <button type="submit" class="btn btn-outline-secondary btn-sm px-2" title="Decrease quantity" aria-label="Decrease quantity">
                                                            <i class="bi bi-dash"></i>
                                                        </button>
                                                    </form>

                                                    <form action="<?= e(url('cart.php')) ?>" method="POST" class="d-flex align-items-center gap-1">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="update_qty">
                                                        <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                                        <input type="number" name="quantity" class="form-control form-control-sm text-center" style="width: 60px;" min="1" max="<?= max(1, $stockQty) ?>" value="<?= $qty ?>" aria-label="Quantity">
                                                        <button type="submit" class="btn btn-outline-navy btn-sm" title="Update quantity">Set</button>
                                                    </form>

                                                    <form action="<?= e(url('cart.php')) ?>" method="POST" class="d-inline">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="increase">
                                                        <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                                        <button type="submit" class="btn btn-outline-secondary btn-sm px-2" title="Increase quantity" aria-label="Increase quantity" <?= $qty >= $stockQty ? 'disabled' : '' ?>>
                                                            <i class="bi bi-plus"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                            <td class="fw-bold text-navy text-nowrap"><?= e(formatBDT($item['subtotal'])) ?></td>
                                            <td class="text-end pe-4">
                                                <form action="<?= e(url('cart.php')) ?>" method="POST" class="d-inline">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="remove">
                                                    <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Remove item">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3 px-4 bg-light border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Prices include transparent ৳ BDT billing.</span>
                            <form action="<?= e(url('cart.php')) ?>" method="POST" onsubmit="return confirm('Clear all items from your shopping cart?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="clear">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    <i class="bi bi-x-circle me-1"></i> Clear Cart
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Cart Summary -->
                <div class="col-lg-4">
                    <div class="rh-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Order Summary</h2>

                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Items (<?= $totalQty ?>)</span>
                            <span class="fw-semibold text-navy"><?= e(formatBDT($subtotal, true)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 small">
                            <span class="text-muted">Delivery Charge</span>
                            <span class="text-success fw-semibold">Free (COD)</span>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold text-navy">Grand Total</span>
                            <span class="fs-4 fw-bold text-accent"><?= e(formatBDT($grandTotal, true)) ?></span>
                        </div>

                        <?php if ($hasStockIssue): ?>
                            <button type="button" class="btn btn-secondary btn-lg w-100 rounded-pill disabled">
                                Resolve Stock Issues First
                            </button>
                        <?php else: ?>
                            <a href="<?= e(url('checkout.php')) ?>" class="btn btn-accent btn-lg w-100 rounded-pill">
                                <i class="bi bi-bag-check me-2"></i>Proceed to Checkout
                            </a>
                        <?php endif; ?>

                        <div class="mt-3 small text-muted text-center">
                            <i class="bi bi-cash-coin text-accent me-1"></i> Cash on Delivery available across Bangladesh
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
