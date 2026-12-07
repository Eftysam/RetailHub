<?php
/**
 * RetailHub - Database-Connected Customer Wishlist
 */
require_once __DIR__ . '/includes/init.php';
requireCustomer();

$pageTitle = 'My Wishlist';
$userId    = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('wishlist.php');
    $action    = $_POST['action'] ?? '';
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;

    if ($action === 'add') {
        $prodStmt = $pdo->prepare("SELECT product_id, product_name FROM products WHERE product_id = ? AND status = 'active' LIMIT 1");
        $prodStmt->execute([$productId]);
        $product = $prodStmt->fetch();

        if (!$product) {
            setFlash('danger', 'Product not found or unavailable.');
            redirect('wishlist.php');
        }

        // Prevent duplicate wishlist entries
        $dupStmt = $pdo->prepare('SELECT wishlist_id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
        $dupStmt->execute([$userId, $productId]);

        if ($dupStmt->fetch()) {
            setFlash('info', '"' . $product['product_name'] . '" is already in your wishlist.');
        } else {
            $insStmt = $pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)');
            $insStmt->execute([$userId, $productId]);
            setFlash('success', '"' . $product['product_name'] . '" added to your wishlist.');
        }
        redirect('wishlist.php');
    }

    if ($action === 'remove') {
        $delStmt = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
        $delStmt->execute([$userId, $productId]);

        if ($delStmt->rowCount() > 0) {
            setFlash('info', 'Product removed from your wishlist.');
        }
        redirect('wishlist.php');
    }

    if ($action === 'move_to_cart') {
        // Verify product is actually in customer's wishlist
        $ownStmt = $pdo->prepare('SELECT wishlist_id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
        $ownStmt->execute([$userId, $productId]);
        if (!$ownStmt->fetch()) {
            setFlash('danger', 'Wishlist item not found.');
            redirect('wishlist.php');
        }

        $result = addProductToCart($pdo, $userId, $productId, 1);
        if ($result['ok']) {
            $delStmt = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
            $delStmt->execute([$userId, $productId]);
            setFlash('success', $result['message'] . ' Moved out of wishlist.');
            redirect('cart.php');
        } else {
            setFlash('danger', $result['message']);
            redirect('wishlist.php');
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT w.wishlist_id, w.created_at AS saved_at,
            p.product_id, p.product_name, p.description, p.price, p.stock_quantity, p.image, p.status,
            c.category_id, c.category_name
     FROM wishlist w
     INNER JOIN products p ON p.product_id = w.product_id
     INNER JOIN categories c ON c.category_id = p.category_id
     WHERE w.user_id = ?
     ORDER BY w.created_at DESC"
);
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="bg-white border-bottom py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Wishlist</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-navy mb-0">My Wishlist (<?= count($wishlistItems) ?>)</h1>
        </div>
        <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3 align-self-start">
            <i class="bi bi-shop me-1"></i> Explore More Products
        </a>
    </div>
</section>

<section class="py-4 py-lg-5">
    <div class="container">
        <?php if (empty($wishlistItems)): ?>
            <div class="rh-card p-5 text-center mx-auto" style="max-width: 560px;">
                <div class="rh-category-icon mx-auto mb-3"><i class="bi bi-heart"></i></div>
                <h2 class="h4 fw-bold text-navy mb-2">Your Wishlist is Empty</h2>
                <p class="text-muted small mb-4">Save favorite items while browsing so you can move them to your cart whenever you are ready.</p>
                <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent rounded-pill px-4">Browse Catalog</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($wishlistItems as $item):
                    $stockQty  = (int) $item['stock_quantity'];
                    $stockInfo = getStockStatus($stockQty);
                    $canOrder  = $item['status'] === 'active' && $stockQty > 0;
                    $detailsUrl = url('product-details.php?id=' . (int) $item['product_id']);
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="rh-product-card">
                            <a href="<?= e($detailsUrl) ?>" class="rh-product-thumb text-decoration-none">
                                <img src="<?= e(productImageUrl($item['image'])) ?>" alt="<?= e($item['product_name']) ?>">
                                <span class="badge bg-<?= e($stockInfo['badge']) ?> position-absolute top-0 start-0 m-2 rounded-pill px-2 py-1">
                                    <?= e($stockInfo['label']) ?>
                                </span>
                            </a>

                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="small text-accent fw-semibold mb-1"><?= e($item['category_name']) ?></div>
                                <h2 class="h6 fw-bold mb-2">
                                    <a href="<?= e($detailsUrl) ?>" class="text-decoration-none text-navy">
                                        <?= e($item['product_name']) ?>
                                    </a>
                                </h2>
                                <p class="text-muted small mb-3 flex-grow-1"><?= e(truncateText($item['description'], 80)) ?></p>

                                <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                                    <span class="rh-price fs-5"><?= e(formatBDT($item['price'])) ?></span>
                                    <small class="<?= e($stockInfo['text_class']) ?> fw-medium">
                                        <?= $canOrder ? $stockQty . ' left' : 'Unavailable' ?>
                                    </small>
                                </div>

                                <div class="d-flex gap-2">
                                    <form action="<?= e(url('wishlist.php')) ?>" method="POST" class="flex-grow-1">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="move_to_cart">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                        <button type="submit" class="btn btn-accent btn-sm w-100 rounded-pill" <?= $canOrder ? '' : 'disabled' ?>>
                                            <i class="bi bi-cart-plus me-1"></i> Move to Cart
                                        </button>
                                    </form>

                                    <form action="<?= e(url('wishlist.php')) ?>" method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3" title="Remove from Wishlist" aria-label="Remove from Wishlist">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
