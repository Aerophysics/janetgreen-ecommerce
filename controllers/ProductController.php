<?php
/*
 * AI Declaration (Controllers)
 * Your contribution: 73%
 *     I handled the MVC structure from the course labs and the rules each step must follow (guest
 *     checkout, bag merge on login, order states).
 *     Why I did this myself: the business rules are what the system is for, so I decided them.
 * AI contribution: 27% (Claude by Anthropic, through Claude Code)
 *     AI drafted the controller methods that link the actions to the classes from my instructions.
 *     Why AI: to write the routine glue code quickly once the rules were set.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Controller: catalogue (products, categories, materials).
 * Views call these methods — never the Model directly.
 */
class ProductController
{
    private $model;

    public function __construct()
    {
        $this->model = new ProductClass();
    }

    // ---- Categories --------------------------------------------------
    public function addCategory(string $name): array
    {
        return $this->model->addCategory($name)
            ? ['success' => true]
            : ['success' => false, 'error' => 'A category with that name already exists.'];
    }
    public function getAllCategories(): array          { return $this->model->getAllCategories(); }
    public function getCategoryById(int $id): ?array   { return $this->model->getCategoryById($id); }
    public function updateCategory(int $id, string $name): array
    {
        if (!$this->model->getCategoryById($id)) {
            return ['success' => false, 'error' => 'Category not found.'];
        }
        return $this->model->updateCategory($id, $name)
            ? ['success' => true]
            : ['success' => false, 'error' => 'A category with that name already exists.'];
    }
    public function deleteCategory(int $id): array
    {
        return $this->model->deleteCategory($id)
            ? ['success' => true]
            : ['success' => false, 'error' => 'Cannot delete: products still use this category.'];
    }

    // ---- Materials ---------------------------------------------------
    public function addMaterial(string $name): array
    {
        return $this->model->addMaterial($name)
            ? ['success' => true]
            : ['success' => false, 'error' => 'A material with that name already exists.'];
    }
    public function getMaterialsInCategories(array $catIds): array { return $this->model->taxCountsInCategories('materials', $catIds); }
    public function getAllMaterials(): array          { return $this->model->getAllMaterials(); }
    public function getShopCategories(): array        { return $this->model->getShopCategories(); }
    public function getShopMaterials(): array         { return $this->model->getShopMaterials(); }
    public function getShopFacetCounts(array $catIds, int $material = 0): array { return $this->model->shopFacetCounts($catIds, $material); }
    public function getPriceBands(): array            { return ProductClass::PRICE_BANDS; }

    /** Search-box suggestions; needs at least 2 characters. */
    public function suggestProducts(string $q): array
    {
        $q = trim($q);
        return mb_strlen($q) >= 2 ? $this->model->suggestProducts(mb_substr($q, 0, 100)) : [];
    }
    public function getMaterialById(int $id): ?array  { return $this->model->getMaterialById($id); }
    public function updateMaterial(int $id, string $name): array
    {
        if (!$this->model->getMaterialById($id)) {
            return ['success' => false, 'error' => 'Material not found.'];
        }
        return $this->model->updateMaterial($id, $name)
            ? ['success' => true]
            : ['success' => false, 'error' => 'A material with that name already exists.'];
    }
    public function deleteMaterial(int $id): array
    {
        return $this->model->deleteMaterial($id)
            ? ['success' => true]
            : ['success' => false, 'error' => 'Cannot delete: products still use this material.'];
    }

    // ---- Products (admin) --------------------------------------------

    /** Checks that the chosen category/material exist. */
    private function validRefs(array $d): bool
    {
        return $this->model->getCategoryById($d['cat'])
            && $this->model->getMaterialById($d['material']);
    }

    public function addProduct(array $d): array
    {
        if (!$this->validRefs($d)) {
            return ['success' => false, 'error' => 'Please choose a valid category and material.'];
        }
        $id = $this->model->addProduct($d['cat'], $d['material'], $d['title'], $d['price'],
                                       $d['stock'], $d['desc'], $d['image'], $d['keywords']);
        return ['success' => true, 'product_id' => $id];
    }

    public function updateProduct(int $id, array $d): array
    {
        if (!$this->model->getProductById($id)) {
            return ['success' => false, 'error' => 'Product not found.'];
        }
        if (!$this->validRefs($d)) {
            return ['success' => false, 'error' => 'Please choose a valid category and material.'];
        }
        $this->model->updateProduct($id, $d['cat'], $d['material'], $d['title'], $d['price'],
                                    $d['stock'], $d['desc'], $d['image'], $d['keywords']);
        return ['success' => true];
    }

    public function updateStock(int $id, int $stock): array
    {
        if ($stock < 0) {
            return ['success' => false, 'error' => 'Stock cannot be negative.'];
        }
        $this->model->updateStock($id, $stock);
        return ['success' => true];
    }

    public function deleteProduct(int $id): array
    {
        $product = $this->model->getProductById($id);
        if (!$product) {
            return ['success' => false, 'error' => 'Product not found.'];
        }
        $extras = array_column($this->model->getProductImages($id), 'image_file');
        if (!$this->model->deleteProduct($id)) {
            return ['success' => false,
                    'error'   => 'This product appears in past orders, so it is kept for records. Set its stock to 0 to stop selling it.'];
        }
        return ['success' => true, 'image' => $product['product_image'], 'extra_images' => $extras];
    }

    // ---- Extra photos -------------------------------------------------
    public const MAX_EXTRA_IMAGES = 8;

    public function getProductImages(int $id): array { return $this->model->getProductImages($id); }

    /** Main photo first, then the extra angles: the list the product page gallery shows. */
    public function getGallery(array $product): array
    {
        $files = [$product['product_image']];
        foreach ($this->model->getProductImages((int) $product['product_id']) as $img) {
            $files[] = $img['image_file'];
        }
        return $files;
    }

    public function addProductImages(int $id, array $files): void
    {
        foreach ($files as $f) {
            $this->model->addProductImage($id, $f);
        }
    }

    /** Removes the chosen extra photos (only ones that belong to this product); returns their file names. */
    public function removeProductImages(int $id, array $imageIds): array
    {
        $removed = [];
        foreach ($imageIds as $imageId) {
            $imageId = positive_int($imageId);
            if ($imageId && ($file = $this->model->deleteProductImage($id, $imageId)) !== null) {
                $removed[] = $file;
            }
        }
        return $removed;
    }

    public function getAllProductsAdmin(string $search = ''): array { return $this->model->getAllProductsAdmin($search); }
    public function getLowStock(int $threshold): array             { return $this->model->getLowStock($threshold); }
    public function countProducts(): int                            { return $this->model->countProducts(); }

    // ---- Products (storefront) ---------------------------------------
    public function getProductById(int $id): ?array               { return $this->model->getProductById($id); }
    public function getFeaturedProducts(int $limit = 8): array    { return $this->model->getFeaturedProducts($limit); }
    public function getLatestProducts(int $limit = 8): array      { return $this->model->getLatestProducts($limit); }
    public function getProductsByCategory(int $id): array         { return $this->model->getProductsByCategory($id); }
    public function getProductsByMaterial(int $id): array         { return $this->model->getProductsByMaterial($id); }
    public function searchProducts(string $q): array              { return $q === '' ? [] : $this->model->searchProducts($q); }
    public function getBestSellers(int $limit = 4): array          { return $this->model->getBestSellers($limit); }
    public function getCategoryShowcase(): array                  { return $this->model->getCategoryShowcase(); }
    public function getRelatedProducts(int $catId, int $excludeId): array
    {
        return $this->model->getRelatedProducts($catId, $excludeId);
    }

    public function filterProducts(array $filters, string $sort, int $page, int $perPage = 12): array
    {
        $page   = max(1, $page);
        $result = $this->model->filterProducts($filters, $sort, $perPage, ($page - 1) * $perPage);
        $result['page']  = $page;
        $result['pages'] = max(1, (int) ceil($result['total'] / $perPage));
        return $result;
    }
}
