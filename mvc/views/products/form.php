<?php
/**
 * RetailHub - Admin Product Add / Edit Form View (MVC)
 */
$isEdit = ($mode === 'edit' && !empty($product));
?>

<div class="mb-3">
    <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Back to Products
    </a>
</div>

<div class="rh-table-card p-4 p-lg-5" style="max-width: 820px;">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="h5 fw-bold text-navy mb-1">
                <?= $isEdit ? 'Edit Product #' . (int) $product['product_id'] : 'Add New Product' ?>
            </h2>
            <p class="text-muted small mb-0">
                <?= $isEdit
                    ? 'Update product pricing in ৳ BDT, stock quantity, or replace the product photo.'
                    : 'Enter product details, price in Bangladeshi Taka (৳ BDT), and initial inventory stock.' ?>
            </p>
        </div>
        <?php if ($isEdit): ?>
            <img src="<?= e(productImageUrl($product['image'])) ?>" alt="<?= e($product['product_name']) ?>" class="rounded-3 border" style="width: 72px; height: 54px; object-fit: cover;">
        <?php endif; ?>
    </div>

    <form action="<?= e($formAction) ?>" method="POST" enctype="multipart/form-data" novalidate>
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
            <label for="prodImage" class="form-label fw-semibold small">
                <?= $isEdit ? 'Replace Product Image (Optional)' : 'Product Image (Optional)' ?>
            </label>
            <input type="file" id="prodImage" name="image" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" accept=".jpg,.jpeg,.png,.webp,.gif">
            <div class="form-text">
                <?= $isEdit
                    ? 'Leave empty to keep the current image. Allowed: JPG, PNG, WebP, GIF (max 2 MB).'
                    : 'Allowed formats: JPG, PNG, WebP, GIF (max 2 MB). A placeholder displays if omitted.' ?>
            </div>
            <?php if (isset($errors['image'])): ?>
                <div class="invalid-feedback"><?= e($errors['image']) ?></div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn <?= $isEdit ? 'btn-navy' : 'btn-accent' ?> rounded-pill px-4">
                <i class="bi <?= $isEdit ? 'bi-save' : 'bi-check-circle' ?> me-1"></i>
                <?= $isEdit ? 'Update Product' : 'Save Product' ?>
            </button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        </div>
    </form>
</div>
