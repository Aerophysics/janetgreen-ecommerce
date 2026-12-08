<?php
/**
 * Model: products, categories, brands and materials. SQL only.
 */
class ProductClass extends Database
{
    /** Shared SELECT for product listings (joins taxonomy names). */
    private const PRODUCT_SELECT =
        'SELECT p.*, c.cat_name, b.brand_name, m.material_name
         FROM products p
         JOIN categories c ON c.cat_id = p.product_cat
         JOIN brands b     ON b.brand_id = p.product_brand
         JOIN materials m  ON m.material_id = p.product_material';

    /** Whitelist of taxonomy tables → [id column, name column, products FK column]. */
    private const TAXONOMIES = [
        'categories' => ['cat_id', 'cat_name', 'product_cat'],
        'brands'     => ['brand_id', 'brand_name', 'product_brand'],
        'materials'  => ['material_id', 'material_name', 'product_material'],
    ];

    // =================================================================
    // Generic taxonomy helpers (table names come only from the whitelist)
    // =================================================================

    private function taxAdd(string $table, string $name): bool
    {
        [, $nameCol] = self::TAXONOMIES[$table];
        try {
            $this->insert("INSERT INTO $table ($nameCol) VALUES (?)", 's', [$name]);
            return true;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) { // duplicate name
                return false;
            }
            throw $e;
        }
    }

    private function taxAll(string $table): array
    {
        [$idCol, $nameCol, $fk] = self::TAXONOMIES[$table];
        return $this->fetchAll(
            "SELECT t.*, COUNT(p.product_id) AS product_count
             FROM $table t LEFT JOIN products p ON p.$fk = t.$idCol
             GROUP BY t.$idCol ORDER BY t.$nameCol ASC"
        );
    }

    /**
     * Materials or brands that have products inside a set of categories, with
     * counts for that set only (used by the shop sidebar). Empty $catIds = whole shop.
     */
    public function taxCountsInCategories(string $table, array $catIds): array
    {
        if (!in_array($table, ['materials', 'brands'], true)) {
            return [];
        }
        [$idCol, $nameCol, $fk] = self::TAXONOMIES[$table];
        $ids = array_values(array_filter(array_map('intval', $catIds)));
        $where = $ids ? ' WHERE p.product_cat IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '';
        return $this->fetchAll(
            "SELECT t.*, COUNT(p.product_id) AS product_count
             FROM $table t JOIN products p ON p.$fk = t.$idCol$where
             GROUP BY t.$idCol ORDER BY t.$nameCol ASC",
            str_repeat('i', count($ids)), $ids
        );
    }

    private function taxById(string $table, int $id): ?array
    {
        [$idCol] = self::TAXONOMIES[$table];
        return $this->fetchOne("SELECT * FROM $table WHERE $idCol = ?", 'i', [$id]);
    }

    private function taxUpdate(string $table, int $id, string $name): bool
    {
        [$idCol, $nameCol] = self::TAXONOMIES[$table];
        try {
            $this->execute("UPDATE $table SET $nameCol = ? WHERE $idCol = ?", 'si', [$name, $id]);
            return true;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                return false;
            }
            throw $e;
        }
    }

    /** Fails (returns false) when products still use this item. */
    private function taxDelete(string $table, int $id): bool
    {
        [$idCol] = self::TAXONOMIES[$table];
        try {
            return $this->execute("DELETE FROM $table WHERE $idCol = ?", 'i', [$id]) > 0;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1451) { // FK constraint
                return false;
            }
            throw $e;
        }
    }

    // ---- Brands ------------------------------------------------------
    public function addBrand(string $name): bool            { return $this->taxAdd('brands', $name); }
    public function getAllBrands(): array                    { return $this->taxAll('brands'); }
    public function getBrandById(int $id): ?array            { return $this->taxById('brands', $id); }
    public function updateBrand(int $id, string $name): bool { return $this->taxUpdate('brands', $id, $name); }
    public function deleteBrand(int $id): bool               { return $this->taxDelete('brands', $id); }

    // ---- Categories --------------------------------------------------
    public function addCategory(string $name): bool            { return $this->taxAdd('categories', $name); }
    public function getAllCategories(): array                  { return $this->taxAll('categories'); }
    public function getCategoryById(int $id): ?array           { return $this->taxById('categories', $id); }
    public function updateCategory(int $id, string $name): bool { return $this->taxUpdate('categories', $id, $name); }
    public function deleteCategory(int $id): bool              { return $this->taxDelete('categories', $id); }

    // ---- Materials ---------------------------------------------------
    public function addMaterial(string $name): bool            { return $this->taxAdd('materials', $name); }
    public function getAllMaterials(): array                   { return $this->taxAll('materials'); }
    public function getMaterialById(int $id): ?array           { return $this->taxById('materials', $id); }
    public function updateMaterial(int $id, string $name): bool { return $this->taxUpdate('materials', $id, $name); }
    public function deleteMaterial(int $id): bool              { return $this->taxDelete('materials', $id); }

    // =================================================================
    // Products — admin
    // =================================================================

    public function addProduct(int $cat, int $brand, int $material, string $title, float $price,
                               int $stock, string $desc, ?string $image, string $keywords): int
    {
        return $this->insert(
            'INSERT INTO products (product_cat, product_brand, product_material, product_title, product_price,
                                   product_stock, product_desc, product_image, product_keywords)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iiisdisss', [$cat, $brand, $material, $title, $price, $stock, $desc, $image, $keywords]
        );
    }

    public function updateProduct(int $id, int $cat, int $brand, int $material, string $title, float $price,
                                  int $stock, string $desc, ?string $image, string $keywords): bool
    {
        $this->execute(
            'UPDATE products SET product_cat = ?, product_brand = ?, product_material = ?, product_title = ?,
                                 product_price = ?, product_stock = ?, product_desc = ?, product_image = ?,
                                 product_keywords = ?
             WHERE product_id = ?',
            'iiisdisssi', [$cat, $brand, $material, $title, $price, $stock, $desc, $image, $keywords, $id]
        );
        return true;
    }

    public function updateStock(int $id, int $stock): bool
    {
        $this->execute('UPDATE products SET product_stock = ? WHERE product_id = ?', 'ii', [$stock, $id]);
        return true;
    }

    /** Returns false when the product appears in past orders (kept for records). */
    public function deleteProduct(int $id): bool
    {
        try {
            return $this->execute('DELETE FROM products WHERE product_id = ?', 'i', [$id]) > 0;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1451) {
                return false;
            }
            throw $e;
        }
    }

    public function getAllProductsAdmin(string $search = ''): array
    {
        if ($search !== '') {
            $like = '%' . $search . '%';
            return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_title LIKE ? OR p.product_keywords LIKE ?
                                   ORDER BY p.product_id DESC', 'ss', [$like, $like]);
        }
        return $this->fetchAll(self::PRODUCT_SELECT . ' ORDER BY p.product_id DESC');
    }

    public function getLowStock(int $threshold): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_stock <= ? ORDER BY p.product_stock ASC',
                               'i', [$threshold]);
    }

    public function countProducts(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM products');
    }

    // =================================================================
    // Products — storefront
    // =================================================================

    public function getProductById(int $id): ?array
    {
        return $this->fetchOne(self::PRODUCT_SELECT . ' WHERE p.product_id = ?', 'i', [$id]);
    }

    public function getFeaturedProducts(int $limit = 8): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_stock > 0 ORDER BY RAND() LIMIT ?',
                               'i', [$limit]);
    }

    public function getLatestProducts(int $limit = 8): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' ORDER BY p.created_at DESC, p.product_id DESC LIMIT ?',
                               'i', [$limit]);
    }

    public function getProductsByCategory(int $catId): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_cat = ? ORDER BY p.product_title', 'i', [$catId]);
    }

    public function getProductsByBrand(int $brandId): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_brand = ? ORDER BY p.product_title', 'i', [$brandId]);
    }

    public function getProductsByMaterial(int $materialId): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_material = ? ORDER BY p.product_title', 'i', [$materialId]);
    }

    public function searchProducts(string $query): array
    {
        $like = '%' . $query . '%';
        return $this->fetchAll(
            self::PRODUCT_SELECT . ' WHERE p.product_title LIKE ? OR p.product_keywords LIKE ?
                                      OR c.cat_name LIKE ? OR m.material_name LIKE ?
                                    ORDER BY p.product_title',
            'ssss', [$like, $like, $like, $like]
        );
    }

    /** Most-sold products (excluding cancelled orders). Empty array before the first sale. */
    public function getBestSellers(int $limit = 4): array
    {
        return $this->fetchAll(
            self::PRODUCT_SELECT . " JOIN (
                 SELECT od.product_id, SUM(od.qty) AS units
                 FROM orderdetails od JOIN orders o ON o.order_id = od.order_id
                 WHERE o.order_status <> 'cancelled'
                 GROUP BY od.product_id
             ) s ON s.product_id = p.product_id
             ORDER BY s.units DESC LIMIT ?",
            'i', [$limit]
        );
    }

    /** Categories with product count and one product photo to use as the tile image. */
    public function getCategoryShowcase(): array
    {
        return $this->fetchAll(
            'SELECT c.cat_id, c.cat_name, COUNT(p.product_id) AS product_count,
                    MAX(p.product_image) AS sample_image
             FROM categories c LEFT JOIN products p ON p.product_cat = c.cat_id
             GROUP BY c.cat_id ORDER BY product_count DESC, c.cat_name ASC'
        );
    }

    public function getRelatedProducts(int $catId, int $excludeId, int $limit = 4): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_cat = ? AND p.product_id <> ?
                               ORDER BY RAND() LIMIT ?', 'iii', [$catId, $excludeId, $limit]);
    }

    /**
     * Catalogue with combined filters, sorting and pagination.
     * $filters keys: cat, brand, material (ints), q (string), in_stock (bool)
     * Returns ['rows' => [...], 'total' => int]
     */
    public function filterProducts(array $filters, string $sort, int $limit, int $offset): array
    {
        $where = [];
        $types = '';
        $params = [];

        foreach (['cat' => 'p.product_cat', 'brand' => 'p.product_brand', 'material' => 'p.product_material'] as $key => $col) {
            if (!empty($filters[$key])) {
                $where[] = "$col = ?";
                $types .= 'i';
                $params[] = (int) $filters[$key];
            }
        }
        if (!empty($filters['cats'])) {                       // a menu department = several categories
            $ids = array_values(array_filter(array_map('intval', (array) $filters['cats'])));
            if ($ids) {
                $where[] = 'p.product_cat IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                $types  .= str_repeat('i', count($ids));
                array_push($params, ...$ids);
            }
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.product_title LIKE ? OR p.product_keywords LIKE ?)';
            $types .= 'ss';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like);
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 'p.product_stock > 0';
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $orderBy = [
            'newest'     => 'p.created_at DESC, p.product_id DESC',
            'price_asc'  => 'p.product_price ASC',
            'price_desc' => 'p.product_price DESC',
            'name'       => 'p.product_title ASC',
        ][$sort] ?? 'p.created_at DESC, p.product_id DESC';

        $total = (int) $this->fetchValue(
            'SELECT COUNT(*) FROM products p
             JOIN categories c ON c.cat_id = p.product_cat
             JOIN brands b ON b.brand_id = p.product_brand
             JOIN materials m ON m.material_id = p.product_material' . $whereSql,
            $types, $params
        );

        $rows = $this->fetchAll(
            self::PRODUCT_SELECT . $whereSql . " ORDER BY $orderBy LIMIT ? OFFSET ?",
            $types . 'ii', array_merge($params, [$limit, $offset])
        );

        return ['rows' => $rows, 'total' => $total];
    }
}
