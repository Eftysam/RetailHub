<?php
/**
 * RetailHub - Product Model (MVC)
 * Encapsulates all database queries for Admin Product Management using PDO.
 */

class ProductModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Fetch all product categories sorted alphabetically.
     */
    public function getCategories(): array
    {
        return getAllCategories($this->pdo);
    }

    /**
     * Fetch filtered, paginated products along with total count and page count.
     *
     * @return array{products: array, total: int, page: int, total_pages: int}
     */
    public function getPaginatedProducts(array $filters, int $page = 1, int $perPage = 10): array
    {
        $search     = trim((string) ($filters['search'] ?? ''));
        $categoryId = (int) ($filters['category'] ?? 0);
        $stockState = (string) ($filters['stock'] ?? 'all');
        $status     = (string) ($filters['status'] ?? 'all');
        $page       = max(1, $page);
        $perPage    = max(1, $perPage);

        $where  = [];
        $params = [];

        if ($search !== '') {
            $where[]  = '(p.product_name LIKE ? OR p.description LIKE ? OR c.category_name LIKE ?)';
            $like     = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($categoryId > 0) {
            $where[]  = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        if ($stockState === 'in_stock') {
            $where[]  = 'p.stock_quantity > ?';
            $params[] = LOW_STOCK_THRESHOLD;
        } elseif ($stockState === 'low_stock') {
            $where[]  = 'p.stock_quantity > 0 AND p.stock_quantity <= ?';
            $params[] = LOW_STOCK_THRESHOLD;
        } elseif ($stockState === 'out_of_stock') {
            $where[] = 'p.stock_quantity <= 0';
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $where[]  = 'p.status = ?';
            $params[] = $status;
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.category_id = p.category_id
             {$whereSql}"
        );
        $countStmt->execute($params);
        $totalProducts = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($totalProducts / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $listSql = "SELECT p.*, c.category_name
                    FROM products p
                    INNER JOIN categories c ON c.category_id = p.category_id
                    {$whereSql}
                    ORDER BY p.product_id DESC
                    LIMIT ? OFFSET ?";
        $listStmt = $this->pdo->prepare($listSql);
        $idx = 1;
        foreach ($params as $val) {
            $listStmt->bindValue($idx++, $val);
        }
        $listStmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $listStmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $listStmt->execute();

        return [
            'products'    => $listStmt->fetchAll(),
            'total'       => $totalProducts,
            'page'        => $page,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Find a single product by ID.
     */
    public function findById(int $productId): ?array
    {
        if ($productId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE product_id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Insert a new product and return the new product_id.
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, product_name, description, price, stock_quantity, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['category_id'],
            $data['product_name'],
            $data['description'],
            $data['price'],
            $data['stock_quantity'],
            $data['image'],
            $data['status'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing product by ID.
     */
    public function update(int $productId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET category_id = ?, product_name = ?, description = ?, price = ?, stock_quantity = ?, image = ?, status = ?
             WHERE product_id = ?'
        );

        return $stmt->execute([
            $data['category_id'],
            $data['product_name'],
            $data['description'],
            $data['price'],
            $data['stock_quantity'],
            $data['image'],
            $data['status'],
            $productId,
        ]);
    }

    /**
     * Delete a product by ID.
     */
    public function delete(int $productId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE product_id = ?');
        $stmt->execute([$productId]);
        return $stmt->rowCount() > 0;
    }
}
