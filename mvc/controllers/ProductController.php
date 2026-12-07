<?php
/**
 * RetailHub - Product Controller (MVC)
 * Coordinates admin authentication, validation, image upload, Model calls, and View rendering.
 */

require_once __DIR__ . '/../models/ProductModel.php';

class ProductController
{
    private PDO $pdo;
    private ProductModel $model;

    public function __construct(PDO $pdo)
    {
        $this->pdo   = $pdo;
        $this->model = new ProductModel($pdo);
    }

    /**
     * Display searchable, paginated product list and handle product deletion.
     */
    public function index(): void
    {
        requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
            requireValidCsrf('admin/products.php');

            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
            $target    = $this->model->findById($productId);

            if (!$target) {
                setFlash('danger', 'Product not found.');
                redirect('admin/products.php');
            }

            $this->model->delete($productId);
            deleteUploadedProductImage($target['image']);

            setFlash('success', 'Product "' . $target['product_name'] . '" deleted successfully.');
            redirect('admin/products.php');
        }

        $search     = trim($_GET['search'] ?? '');
        $categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
        $stockState = $_GET['stock'] ?? 'all';
        $status     = $_GET['status'] ?? 'all';
        $page       = max(1, (int) ($_GET['page'] ?? 1));

        $categories = $this->model->getCategories();
        $result     = $this->model->getPaginatedProducts([
            'search'   => $search,
            'category' => $categoryId,
            'stock'    => $stockState,
            'status'   => $status,
        ], $page, 10);

        $buildAdminProductsUrl = static function (array $overrides = []) use ($search, $categoryId, $stockState, $status): string {
            $query = array_filter([
                'search'   => $overrides['search'] ?? $search,
                'category' => $overrides['category'] ?? ($categoryId > 0 ? $categoryId : ''),
                'stock'    => $overrides['stock'] ?? ($stockState !== 'all' ? $stockState : ''),
                'status'   => $overrides['status'] ?? ($status !== 'all' ? $status : ''),
                'page'     => $overrides['page'] ?? '',
            ], static fn ($v) => $v !== '' && $v !== null && $v !== 0);

            return url('admin/products.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
        };

        $this->render('products/index.php', [
            'pageTitle'             => 'Manage Products',
            'categories'            => $categories,
            'products'              => $result['products'],
            'totalProducts'         => $result['total'],
            'page'                  => $result['page'],
            'totalPages'            => $result['total_pages'],
            'search'                => $search,
            'categoryId'            => $categoryId,
            'stockState'            => $stockState,
            'status'                => $status,
            'buildAdminProductsUrl' => $buildAdminProductsUrl,
        ]);
    }

    /**
     * Handle adding a new product (GET form & POST submission).
     */
    public function create(): void
    {
        requireAdmin();

        $categories = $this->model->getCategories();
        $errors     = [];
        $form       = [
            'product_name'   => '',
            'category_id'    => '',
            'description'    => '',
            'price'          => '',
            'stock_quantity' => '10',
            'status'         => 'active',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requireValidCsrf('admin/add-product.php');

            $validation = validateProductInput($this->pdo, $_POST);
            $data       = $validation['data'];
            $errors     = $validation['errors'];
            $form       = $this->mapFormValues($data);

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
                $data['image'] = $uploadedImagePath;
                $this->model->create($data);

                setFlash('success', 'Product "' . $data['product_name'] . '" added successfully.');
                redirect('admin/products.php');
            }
        }

        $this->render('products/form.php', [
            'pageTitle'  => 'Add New Product',
            'mode'       => 'create',
            'categories' => $categories,
            'errors'     => $errors,
            'form'       => $form,
            'product'    => null,
            'formAction' => url('admin/add-product.php'),
        ]);
    }

    /**
     * Handle editing an existing product (GET form & POST update).
     */
    public function edit(): void
    {
        requireAdmin();

        $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $product   = $this->model->findById($productId);

        if (!$product) {
            setFlash('danger', $productId <= 0 ? 'Invalid product ID.' : 'Product not found.');
            redirect('admin/products.php');
        }

        $categories = $this->model->getCategories();
        $errors     = [];
        $form       = [
            'product_name'   => $product['product_name'],
            'category_id'    => (string) $product['category_id'],
            'description'    => $product['description'] ?? '',
            'price'          => (string) $product['price'],
            'stock_quantity' => (string) $product['stock_quantity'],
            'status'         => $product['status'],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requireValidCsrf('admin/edit-product.php?id=' . $productId);

            $validation = validateProductInput($this->pdo, $_POST);
            $data       = $validation['data'];
            $errors     = $validation['errors'];
            $form       = $this->mapFormValues($data);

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
                $data['image'] = $newImagePath ?? $product['image'];
                $this->model->update($productId, $data);

                // Remove old uploaded image only after DB update succeeds
                if ($newImagePath !== null && $product['image'] !== $newImagePath) {
                    deleteUploadedProductImage($product['image']);
                }

                setFlash('success', 'Product "' . $data['product_name'] . '" updated successfully.');
                redirect('admin/products.php');
            }
        }

        $this->render('products/form.php', [
            'pageTitle'  => 'Edit Product',
            'mode'       => 'edit',
            'categories' => $categories,
            'errors'     => $errors,
            'form'       => $form,
            'product'    => $product,
            'formAction' => url('admin/edit-product.php?id=' . $productId),
        ]);
    }

    /**
     * Preserve submitted values for re-rendering the form on validation errors.
     */
    private function mapFormValues(array $data): array
    {
        return [
            'product_name'   => $data['product_name'],
            'category_id'    => (string) $data['category_id'],
            'description'    => $data['description'],
            'price'          => $data['price_raw'],
            'stock_quantity' => $data['stock_raw'],
            'status'         => $data['status'],
        ];
    }

    /**
     * Render a view template wrapped in the existing Admin layout shell.
     */
    private function render(string $viewRelativePath, array $viewData): void
    {
        $pageTitle = $viewData['pageTitle'] ?? 'Manage Products';
        extract($viewData, EXTR_SKIP);

        require ROOT_PATH . '/includes/admin-header.php';
        require __DIR__ . '/../views/' . $viewRelativePath;
        require ROOT_PATH . '/includes/admin-footer.php';
    }
}
