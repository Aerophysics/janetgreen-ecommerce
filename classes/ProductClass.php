<?php
/*
 * AI Declaration (Models / classes)
 * Your contribution: 69%
 *     I handled the data the business needs (products, bags, orders, payments, customers), the rules
 *     on top of it, and checking the queries.
 *     Why I did this myself: the data model reflects how the business actually works.
 * AI contribution: 31% (Claude by Anthropic, through Claude Code)
 *     AI drafted the prepared-statement database queries from my instructions.
 *     Why AI: to write secure prepared statements consistently.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Model: products, categories and materials. SQL only.
 */
class ProductClass extends Database
{
    /** Shared SELECT for product listings (joins taxonomy names). */
    private const PRODUCT_SELECT =
        'SELECT p.*, c.cat_name, m.material_name
         FROM products p
         JOIN categories c ON c.cat_id = p.product_cat
         JOIN materials m  ON m.material_id = p.product_material';

    /** Storefront rule: products with no stock are not listed (admins still see them). */
    private const IN_STOCK = 'p.product_stock > 0';

    /** Price bands for the shop filter: key => [label, min, max] (max exclusive, null = no limit). */
    public const PRICE_BANDS = [
        'u30'    => ['Under GH₵ 30',       0,   30],
        '30-60'  => ['GH₵ 30 – 60',       30,   60],
        '60-120' => ['GH₵ 60 – 120',      60,  120],
        'o120'   => ['GH₵ 120 and above', 120, null],
    ];

    /** Titles that describe a set or multipack, e.g. "(6 pcs)", "Set of 3", "24-Piece", "Pack". */
    private const SET_SQL = "p.product_title REGEXP '(pcs|set|pack|piece)'";

    /** Whitelist of taxonomy tables → [id column, name column, products FK column]. */
    private const TAXONOMIES = [
        'categories' => ['cat_id', 'cat_name', 'product_cat'],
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

    private function taxAll(string $table, bool $inStockOnly = false): array
    {
        [$idCol, $nameCol, $fk] = self::TAXONOMIES[$table];
        $stock = $inStockOnly ? ' AND ' . self::IN_STOCK : '';
        return $this->fetchAll(
            "SELECT t.*, COUNT(p.product_id) AS product_count
             FROM $table t LEFT JOIN products p ON p.$fk = t.$idCol$stock
             GROUP BY t.$idCol ORDER BY t.$nameCol ASC"
        );
    }

    /**
     * Materials that have products inside a set of categories, with
     * counts for that set only (used by the shop sidebar). Empty $catIds = whole shop.
     */
    public function taxCountsInCategories(string $table, array $catIds): array
    {
        if (!in_array($table, ['materials'], true)) {
            return [];
        }
        [$idCol, $nameCol, $fk] = self::TAXONOMIES[$table];
        $ids = array_values(array_filter(array_map('intval', $catIds)));
        $where = ' WHERE ' . self::IN_STOCK . ($ids ? ' AND p.product_cat IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '');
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

    public function addProduct(int $cat, int $material, string $title, float $price,
                               int $stock, string $desc, ?string $image, string $keywords): int
    {
        return $this->insert(
            'INSERT INTO products (product_cat, product_material, product_title, product_price,
                                   product_stock, product_desc, product_image, product_keywords)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'iisdisss', [$cat, $material, $title, $price, $stock, $desc, $image, $keywords]
        );
    }

    public function updateProduct(int $id, int $cat, int $material, string $title, float $price,
                                  int $stock, string $desc, ?string $image, string $keywords): bool
    {
        $this->execute(
            'UPDATE products SET product_cat = ?, product_material = ?, product_title = ?,
                                 product_price = ?, product_stock = ?, product_desc = ?, product_image = ?,
                                 product_keywords = ?
             WHERE product_id = ?',
            'iisdisssi', [$cat, $material, $title, $price, $stock, $desc, $image, $keywords, $id]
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

    // ---- Extra photos (other angles) ----------------------------------

    /** Extra photos of one product, in display order. */
    public function getProductImages(int $productId): array
    {
        return $this->fetchAll('SELECT image_id, image_file FROM product_images WHERE product_id = ?
                                ORDER BY sort_order, image_id', 'i', [$productId]);
    }

    public function addProductImage(int $productId, string $file): void
    {
        $next = (int) $this->fetchValue('SELECT COALESCE(MAX(sort_order), 1) + 1 FROM product_images WHERE product_id = ?',
                                        'i', [$productId]);
        $this->insert('INSERT INTO product_images (product_id, image_file, sort_order) VALUES (?, ?, ?)',
                      'isi', [$productId, $file, $next]);
    }

    /** Removes one extra photo of this product; returns its file name (null if it was not found). */
    public function deleteProductImage(int $productId, int $imageId): ?string
    {
        $file = $this->fetchValue('SELECT image_file FROM product_images WHERE image_id = ? AND product_id = ?',
                                  'ii', [$imageId, $productId]);
        if ($file === null || $file === false) {
            return null;
        }
        $this->execute('DELETE FROM product_images WHERE image_id = ?', 'i', [$imageId]);
        return (string) $file;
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

    /** Categories / materials with counts of in-stock products only (for the shop menus). */
    public function getShopCategories(): array { return $this->taxAll('categories', true); }
    public function getShopMaterials(): array  { return $this->taxAll('materials', true); }

    /**
     * In-stock product counts per price band and per pack type, inside a set of
     * categories (empty = whole shop), optionally within one material.
     * Returns ['price' => [band => n], 'pack' => ['set' => n, 'single' => n]]
     */
    public function shopFacetCounts(array $catIds, int $material = 0): array
    {
        $ids    = array_values(array_filter(array_map('intval', $catIds)));
        $where  = [self::IN_STOCK];
        $types  = '';
        $params = [];
        if ($ids) {
            $where[] = 'p.product_cat IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $types  .= str_repeat('i', count($ids));
            array_push($params, ...$ids);
        }
        if ($material) {
            $where[] = 'p.product_material = ?';
            $types  .= 'i';
            $params[] = $material;
        }
        $cols = [];
        foreach (self::PRICE_BANDS as $key => [, $lo, $hi]) {
            $cols[] = 'SUM(p.product_price >= ' . (float) $lo . ($hi !== null ? ' AND p.product_price < ' . (float) $hi : '') . ") AS `p_$key`";
        }
        $cols[] = 'SUM(' . self::SET_SQL . ') AS pack_set';
        $cols[] = 'SUM(NOT ' . self::SET_SQL . ') AS pack_single';
        $row = $this->fetchOne('SELECT ' . implode(', ', $cols) . ' FROM products p WHERE ' . implode(' AND ', $where), $types, $params) ?? [];

        $out = ['price' => [], 'pack' => ['set' => (int) ($row['pack_set'] ?? 0), 'single' => (int) ($row['pack_single'] ?? 0)]];
        foreach (array_keys(self::PRICE_BANDS) as $key) {
            $out['price'][$key] = (int) ($row["p_$key"] ?? 0);
        }
        return $out;
    }

    /** Quick matches for the search box while the customer types (title first, then keywords). */
    public function suggestProducts(string $query, int $limit = 6): array
    {
        $like  = '%' . $query . '%';
        $start = $query . '%';
        return $this->fetchAll(
            'SELECT p.product_id, p.product_title, p.product_price, p.product_image, c.cat_name
             FROM products p JOIN categories c ON c.cat_id = p.product_cat
             WHERE ' . self::IN_STOCK . ' AND (p.product_title LIKE ? OR p.product_keywords LIKE ? OR c.cat_name LIKE ?)
             ORDER BY (p.product_title LIKE ?) DESC, (p.product_title LIKE ?) DESC, p.product_title
             LIMIT ?',
            'sssssi', [$like, $like, $like, $start, $like, $limit]
        );
    }

    public function getProductById(int $id): ?array
    {
        return $this->fetchOne(self::PRODUCT_SELECT . ' WHERE p.product_id = ?', 'i', [$id]);
    }

    public function getFeaturedProducts(int $limit = 8): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE ' . self::IN_STOCK . ' ORDER BY RAND() LIMIT ?',
                               'i', [$limit]);
    }

    public function getLatestProducts(int $limit = 8): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE ' . self::IN_STOCK . ' ORDER BY p.created_at DESC, p.product_id DESC LIMIT ?',
                               'i', [$limit]);
    }

    public function getProductsByCategory(int $catId): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_cat = ? AND ' . self::IN_STOCK . ' ORDER BY p.product_title', 'i', [$catId]);
    }

    public function getProductsByMaterial(int $materialId): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_material = ? AND ' . self::IN_STOCK . ' ORDER BY p.product_title', 'i', [$materialId]);
    }

    public function searchProducts(string $query): array
    {
        $like = '%' . $query . '%';
        return $this->fetchAll(
            self::PRODUCT_SELECT . ' WHERE ' . self::IN_STOCK . ' AND (p.product_title LIKE ? OR p.product_keywords LIKE ?
                                      OR c.cat_name LIKE ? OR m.material_name LIKE ?)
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
             WHERE " . self::IN_STOCK . "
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
             FROM categories c LEFT JOIN products p ON p.product_cat = c.cat_id AND ' . self::IN_STOCK . '
             GROUP BY c.cat_id ORDER BY product_count DESC, c.cat_name ASC'
        );
    }

    public function getRelatedProducts(int $catId, int $excludeId, int $limit = 4): array
    {
        return $this->fetchAll(self::PRODUCT_SELECT . ' WHERE p.product_cat = ? AND p.product_id <> ? AND ' . self::IN_STOCK . '
                               ORDER BY RAND() LIMIT ?', 'iii', [$catId, $excludeId, $limit]);
    }

    /**
     * Catalogue with combined filters, sorting and pagination.
     * $filters keys: cat, material (ints), cats (int[]), q (string), price (PRICE_BANDS key),
     *                min_price / max_price (floats), pack ('set' | 'single'). Out-of-stock items are never listed.
     * Returns ['rows' => [...], 'total' => int]
     */
    public function filterProducts(array $filters, string $sort, int $limit, int $offset): array
    {
        $where = [self::IN_STOCK];
        $types = '';
        $params = [];

        foreach (['cat' => 'p.product_cat', 'material' => 'p.product_material'] as $key => $col) {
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
        if (!empty($filters['price']) && isset(self::PRICE_BANDS[$filters['price']])) {
            [, $lo, $hi] = self::PRICE_BANDS[$filters['price']];
            $where[] = 'p.product_price >= ?';
            $types .= 'd';
            $params[] = $lo;
            if ($hi !== null) {
                $where[] = 'p.product_price < ?';
                $types .= 'd';
                $params[] = $hi;
            }
        }
        if (!empty($filters['min_price'])) {
            $where[] = 'p.product_price >= ?';
            $types .= 'd';
            $params[] = (float) $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[] = 'p.product_price <= ?';
            $types .= 'd';
            $params[] = (float) $filters['max_price'];
        }
        if (($filters['pack'] ?? '') === 'set') {
            $where[] = self::SET_SQL;
        } elseif (($filters['pack'] ?? '') === 'single') {
            $where[] = 'NOT ' . self::SET_SQL;
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $orderBy = [
            'newest'     => 'p.created_at DESC, p.product_id DESC',
            'price_asc'  => 'p.product_price ASC',
            'price_desc' => 'p.product_price DESC',
            'name'       => 'p.product_title ASC',
        ][$sort] ?? 'p.created_at DESC, p.product_id DESC';

        $total = (int) $this->fetchValue(
            'SELECT COUNT(*) FROM products p
             JOIN categories c ON c.cat_id = p.product_cat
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
