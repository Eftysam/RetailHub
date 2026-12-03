<?php
/**
 * RetailHub - Admin Add New Product
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$pageTitle = 'Add New Product';
$categories = getAllCategories($pdo);

$errors = [];
$form = [
    'product_name'   => '',
    'category_id'    => '',
    'description'    => '',
    'price'          => '',
    'stock_quantity' => '10',
    'status'         => 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('admin/add-product.php');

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

    $uploadedImagePath = null;
    if (empty($errors)) {
        $uploadResult = handleProductImageUpload($_FILES['image'] ?? []);
        if (!$uploadResult['ok']) {
            $errors['image'] = $uploadResult['error'];
        } else {
            $uploadedImagePath = $uploadResult['path'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO products (category_id, product_name, description, price, stock_quantity, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['category_id'],
            $data['product_name'],
            $data['description'],
            $data['price'],
            $data['stock_quantity'],
            $uploadedImagePath,
            $data['status'],
        ]);

        setFlash('success', 'Product "' . $data['product_name'] . '" added successfully.');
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
    <h2 class="h5 fw-bold text-navy mb-1">Add New Product</h2>
    <p class="text-muted small mb-4">Enter product details, price in Bangladeshi Taka (৳ BDT), and initial inventory stock.</p>

    <form action="<?= e(url('admin/add-product.php')) ?>" method="POST" enctype="multipart/form-data" novalidate>
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
            <div class="col-md-7">
                <label for="prodName" class="form-label fw-semibold small">Product Name <span class="text-danger">*</span></label>
                <input type="text" id="prodName" name="product_name" class="form-control <?= isset($errors['product_name']) ? 'is-invalid' : '' ?>" value="<?= e($form['product_name']) ?>" placeholder="e.g., SmartFit Watch" required>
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
            <textarea id="prodDesc" name="description" rows="4" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" placeholder="Describe key features, materials, and specifications..." required><?= e($form['description']) ?></textarea>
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
            <label for="prodImage" class="form-label fw-semibold small">Product Image (Optional)</label>
            <input type="file" id="prodImage" name="image" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" accept=".jpg,.jpeg,.png,.webp,.gif">
            <div class="form-text">Allowed formats: JPG, PNG, WebP, GIF (max 2 MB). A placeholder displays if omitted.</div>
            <?php if (isset($errors['image'])): ?>
                <div class="invalid-feedback"><?= e($errors['image']) ?></div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-accent rounded-pill px-4">
                <i class="bi bi-check-circle me-1"></i> Save Product
            </button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
