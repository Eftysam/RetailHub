<?php
/**
 * RetailHub - Admin Edit Existing Product
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($productId <= 0) {
    setFlash('danger', 'Invalid product ID.');
    redirect('admin/products.php');
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ? LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('danger', 'Product not found.');
    redirect('admin/products.php');
}

$pageTitle  = 'Edit Product';
$categories = getAllCategories($pdo);
$errors     = [];

$form = [
    'product_name'   => $product['product_name'],
    'category_id'    => (string) $product['category_id'],
    'description'    => $product['description'] ?? '',
    'price'          => (string) $product['price'],
    'stock_quantity' => (string) $product['stock_quantity'],
    'status'         => $product['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('admin/edit-product.php?id=' . $productId);

    $validation = validateProductInput($pdo, $_POST);
    $data   = $validation['data'];
    $errors = $validation['errors'];

    $form = [
        'product_name'   => $data['product_name'],
        'category_id'    => (string) $data['category_id'],
        'description'    => $data['description'],
        'price'          => $data['price_raw'],
        'stock_quantity' => $data['stock_raw'],
        'status'         => $data['status'],
    ];

    $newImagePath = null;
    if (empty($errors)) {
        $uploadResult = handleProductImageUpload($_FILES['image'] ?? []);
        if (!$uploadResult['ok']) {
            $errors['image'] = $uploadResult['error'];
        } else {
            $newImagePath = $uploadResult['path'];
        }
    }

    if (empty($errors)) {
        $finalImage = $newImagePath ?? $product['image'];

        $updStmt = $pdo->prepare(
            'UPDATE products
             SET category_id = ?, product_name = ?, description = ?, price = ?, stock_quantity = ?, image = ?, status = ?
             WHERE product_id = ?'
        );
        $updStmt->execute([
            $data['category_id'],
            $data['product_name'],
            $data['description'],
            $data['price'],
            $data['stock_quantity'],
            $finalImage,
            $data['status'],
            $productId,
        ]);

        // Clean up old uploaded image only after DB update succeeds
        if ($newImagePath !== null && $product['image'] !== $newImagePath) {
            deleteUploadedProductImage($product['image']);
        }

        setFlash('success', 'Product "' . $data['product_name'] . '" updated successfully.');
        redirect('admin/products.php');
    }
}

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="mb-3">
    <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Back to Products
    </a>
</div>

<div class="rh-table-card p-4 p-lg-5" style="max-width: 820px;">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="h5 fw-bold text-navy mb-1">Edit Product #<?= (int) $product['product_id'] ?></h2>
            <p class="text-muted small mb-0">Update product pricing in ৳ BDT, stock quantity, or replace the product photo.</p>
        </div>
        <img src="<?= e(productImageUrl($product['image'])) ?>" alt="<?= e($product['product_name']) ?>" class="rounded-3 border" style="width: 72px; height: 54px; object-fit: cover;">
    </div>

    <form action="<?= e(url('admin/edit-product.php?id=' . $productId)) ?>" method="POST" enctype="multipart/form-data" novalidate>
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
            <div class="col-md-7">
                <label for="prodName" class="form-label fw-semibold small">Product Name <span class="text-danger">*</span></label>
                <input type="text" id="prodName" name="product_name" class="form-control <?= isset($errors['product_name']) ? 'is-invalid' : '' ?>" value="<?= e($form['product_name']) ?>" required>
                <?php if (isset($errors['product_name'])): ?>
                    <div class="invalid-feedback"><?= e($errors['product_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-5">
                <label for="prodCat" class="form-label fw-semibold small">Category <span class="text-danger">*</span></label>
                <select id="prodCat" name="category_id" class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>" <?= (string) $cat['category_id'] === $form['category_id'] ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?>
                    <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mb-3">
            <label for="prodDesc" class="form-label fw-semibold small">Description <span class="text-danger">*</span></label>
            <textarea id="prodDesc" name="description" rows="4" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" required><?= e($form['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <div class="invalid-feedback"><?= e($errors['description']) ?></div>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="prodPrice" class="form-label fw-semibold small">Price (৳ BDT) <span class="text-danger">*</span></label>
                <div class="input-group has-validation">
                    <span class="input-group-text">৳</span>
                    <input type="number" id="prodPrice" name="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" min="1" step="0.01" value="<?= e($form['price']) ?>" required>
                    <?php if (isset($errors['price'])): ?>
                        <div class="invalid-feedback"><?= e($errors['price']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <label for="prodStock" class="form-label fw-semibold small">Stock Quantity <span class="text-danger">*</span></label>
                <input type="number" id="prodStock" name="stock_quantity" class="form-control <?= isset($errors['stock_quantity']) ? 'is-invalid' : '' ?>" min="0" step="1" value="<?= e($form['stock_quantity']) ?>" required>
                <div class="form-text">Low-stock alert triggers at &le; <?= LOW_STOCK_THRESHOLD ?> units.</div>
                <?php if (isset($errors['stock_quantity'])): ?>
                    <div class="invalid-feedback"><?= e($errors['stock_quantity']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <label for="prodStatus" class="form-label fw-semibold small">Status <span class="text-danger">*</span></label>
                <select id="prodStatus" name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>">
                    <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active (Visible)</option>
                    <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive (Hidden)</option>
                </select>
                <?php if (isset($errors['status'])): ?>
                    <div class="invalid-feedback"><?= e($errors['status']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mb-4">
            <label for="prodImage" class="form-label fw-semibold small">Replace Product Image (Optional)</label>
            <input type="file" id="prodImage" name="image" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" accept=".jpg,.jpeg,.png,.webp,.gif">
            <div class="form-text">Leave empty to keep the current image. Allowed: JPG, PNG, WebP, GIF (max 2 MB).</div>
            <?php if (isset($errors['image'])): ?>
                <div class="invalid-feedback"><?= e($errors['image']) ?></div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy rounded-pill px-4">
                <i class="bi bi-save me-1"></i> Update Product
            </button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
