<?php
/**
 * RetailHub - Admin Category Management
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$pageTitle = 'Manage Categories';

$errors = [];
$editCategory = null;
$formName = '';
$formDesc = '';

// Handle POST actions BEFORE output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('admin/categories.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $catId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
        $name  = trim($_POST['category_name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');

        $formName = $name;
        $formDesc = $desc;

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['category_name'] = 'Category name must be between 2 and 100 characters.';
        } else {
            if ($action === 'update') {
                $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE LOWER(category_name) = LOWER(?) AND category_id <> ?');
                $dupStmt->execute([$name, $catId]);
            } else {
                $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE LOWER(category_name) = LOWER(?)');
                $dupStmt->execute([$name]);
            }

            if ((int) $dupStmt->fetchColumn() > 0) {
                $errors['category_name'] = 'A category with this name already exists.';
            }
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
                $stmt->execute([$name, $desc]);
                setFlash('success', "Category \"{$name}\" added successfully.");
            } else {
                $stmt = $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
                $stmt->execute([$name, $desc, $catId]);
                setFlash('success', "Category \"{$name}\" updated successfully.");
            }
            redirect('admin/categories.php');
        }

        if ($action === 'update' && $catId > 0) {
            $editCategory = ['category_id' => $catId, 'category_name' => $name, 'description' => $desc];
        }
    } elseif ($action === 'delete') {
        $catId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $countStmt->execute([$catId]);
        $assignedCount = (int) $countStmt->fetchColumn();

        if ($assignedCount > 0) {
            setFlash('warning', "Cannot delete this category because {$assignedCount} product(s) are still assigned to it. Reassign those products first.");
            redirect('admin/categories.php?reassign=' . $catId);
        }

        $delStmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
        $delStmt->execute([$catId]);

        if ($delStmt->rowCount() > 0) {
            setFlash('success', 'Category deleted successfully.');
        } else {
            setFlash('danger', 'Category not found.');
        }
        redirect('admin/categories.php');
    } elseif ($action === 'reassign_delete') {
        $sourceId = filter_input(INPUT_POST, 'source_category_id', FILTER_VALIDATE_INT) ?: 0;
        $targetId = filter_input(INPUT_POST, 'target_category_id', FILTER_VALIDATE_INT) ?: 0;

        if ($sourceId <= 0 || $targetId <= 0 || $sourceId === $targetId) {
            setFlash('danger', 'Please select a valid target category for reassignment.');
            redirect('admin/categories.php?reassign=' . $sourceId);
        }

        try {
            $pdo->beginTransaction();

            $targetCheck = $pdo->prepare('SELECT category_name FROM categories WHERE category_id = ? LIMIT 1');
            $targetCheck->execute([$targetId]);
            $targetName = $targetCheck->fetchColumn();

            if (!$targetName) {
                throw new RuntimeException('Target category not found.');
            }

            $moveStmt = $pdo->prepare('UPDATE products SET category_id = ? WHERE category_id = ?');
            $moveStmt->execute([$targetId, $sourceId]);
            $movedCount = $moveStmt->rowCount();

            $delStmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
            $delStmt->execute([$sourceId]);

            $pdo->commit();
            setFlash('success', "Reassigned {$movedCount} product(s) to \"{$targetName}\" and deleted the category.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'Failed to reassign and delete category: ' . $e->getMessage());
        }
        redirect('admin/categories.php');
    }
}

// Fetch all categories with product counts
$categories = $pdo->query(
    'SELECT c.category_id, c.category_name, c.description, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id
     GROUP BY c.category_id, c.category_name, c.description
     ORDER BY c.category_name ASC'
)->fetchAll();

// Check if editing via GET
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
if ($editId > 0 && $editCategory === null) {
    foreach ($categories as $cat) {
        if ((int) $cat['category_id'] === $editId) {
            $editCategory = $cat;
            $formName = $cat['category_name'];
            $formDesc = $cat['description'] ?? '';
            break;
        }
    }
}

// Check if reassign-and-delete prompt requested
$reassignId = filter_input(INPUT_GET, 'reassign', FILTER_VALIDATE_INT) ?: 0;
$reassignCat = null;
if ($reassignId > 0) {
    foreach ($categories as $cat) {
        if ((int) $cat['category_id'] === $reassignId && (int) $cat['product_count'] > 0) {
            $reassignCat = $cat;
            break;
        }
    }
}

require __DIR__ . '/../includes/admin-header.php';
?>

<?php if ($reassignCat && count($categories) > 1): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1">
            <i class="bi bi-arrow-left-right me-1"></i>
            Safely Reassign &amp; Delete "<?= e($reassignCat['category_name']) ?>"
        </div>
        <p class="small mb-3">
            This category currently has <strong><?= (int) $reassignCat['product_count'] ?></strong> assigned product(s). Move them to another category before deleting:
        </p>
        <form action="<?= e(url('admin/categories.php')) ?>" method="POST" class="row g-2 align-items-center">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="reassign_delete">
            <input type="hidden" name="source_category_id" value="<?= (int) $reassignCat['category_id'] ?>">
            <div class="col-md-6">
                <select name="target_category_id" class="form-select form-select-sm" required>
                    <option value="">-- Select Target Category --</option>
                    <?php foreach ($categories as $target): ?>
                        <?php if ((int) $target['category_id'] !== (int) $reassignCat['category_id']): ?>
                            <option value="<?= (int) $target['category_id'] ?>"><?= e($target['category_name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3" data-confirm="Move all products to the selected category and delete this category?">
                    Reassign &amp; Delete
                </button>
                <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Add / Edit Category Form -->
    <div class="col-lg-4">
        <div class="rh-table-card p-4">
            <h2 class="h5 fw-bold text-navy mb-1">
                <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
            </h2>
            <p class="text-muted small mb-4">
                <?= $editCategory ? 'Update category name or description.' : 'Organize RetailHub products into clear departments.' ?>
            </p>

            <form action="<?= e(url('admin/categories.php')) ?>" method="POST" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                <?php if ($editCategory): ?>
                    <input type="hidden" name="category_id" value="<?= (int) $editCategory['category_id'] ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="catName" class="form-label fw-semibold small">Category Name <span class="text-danger">*</span></label>
                    <input type="text" id="catName" name="category_name" class="form-control <?= isset($errors['category_name']) ? 'is-invalid' : '' ?>" value="<?= e($formName) ?>" placeholder="e.g., Smart Home" required>
                    <?php if (isset($errors['category_name'])): ?>
                        <div class="invalid-feedback"><?= e($errors['category_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="catDesc" class="form-label fw-semibold small">Description</label>
                    <textarea id="catDesc" name="description" rows="3" class="form-control" placeholder="Short summary of items in this category..."><?= e($formDesc) ?></textarea>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-navy rounded-pill">
                        <i class="bi <?= $editCategory ? 'bi-save' : 'bi-plus-circle' ?> me-1"></i>
                        <?= $editCategory ? 'Update Category' : 'Add Category' ?>
                    </button>
                    <?php if ($editCategory): ?>
                        <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-outline-secondary rounded-pill">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="col-lg-8">
        <div class="rh-table-card">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 fw-bold text-navy mb-0">All Categories (<?= count($categories) ?>)</h2>
                <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3">
                    <i class="bi bi-box-seam me-1"></i> Manage Products
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Category</th>
                            <th>Description</th>
                            <th class="text-center">Products</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No categories created yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-navy"><?= e($cat['category_name']) ?></td>
                                    <td class="small text-muted"><?= e(truncateText($cat['description'] ?: 'No description', 65)) ?></td>
                                    <td class="text-center">
                                        <a href="<?= e(url('admin/products.php?category=' . (int) $cat['category_id'])) ?>" class="badge bg-light text-navy border text-decoration-none">
                                            <?= (int) $cat['product_count'] ?>
                                        </a>
                                    </td>
                                    <td class="text-end pe-4 text-nowrap">
                                        <a href="<?= e(url('admin/categories.php?edit=' . (int) $cat['category_id'])) ?>" class="btn btn-sm btn-outline-navy rounded-pill px-3 me-1">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form action="<?= e(url('admin/categories.php')) ?>" method="POST" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm="Delete category '<?= e($cat['category_name']) ?>'?">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
