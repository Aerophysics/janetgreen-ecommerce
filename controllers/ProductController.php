<?php
/**
 * Controller: catalogue (products, categories, brands, materials).
 * Views call these methods — never the Model directly.
 */
class ProductController
{
    private $model;

    public function __construct()
    {
        $this->model = new ProductClass();
    }

    // ---- Brands ------------------------------------------------------
    public function addBrand(string $name): array
    {
        return $this->model->addBrand($name)
            ? ['success' => true]
            : ['success' => false, 'error' => 'A brand with that name already exists.'];
    }
    public function getAllBrands(): array           { return $this->model->getAllBrands(); }
    public function getBrandById(int $id): ?array   { return $this->model->getBrandById($id); }
    public function updateBrand(int $id, string $name): array
    {
        if (!$this->model->getBrandById($id)) {
            return ['success' => false, 'error' => 'Brand not found.'];
        }
        return $this->model->updateBrand($id, $name)
            ? ['success' => true]
            : ['success' => false, 'error' => 'A brand with that name already exists.'];
    }
    public function deleteBrand(int $id): array
    {
        return $this->model->deleteBrand($id)
            ? ['success' => true]
            : ['success' => false, 'error' => 'Cannot delete: products still use this brand.'];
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
    public function getBrandsInCategories(array $catIds): array    { return $this->model->taxCountsInCategories('brands', $catIds); }
    public function getAllMaterials(): array          { return $this->model->getAllMaterials(); }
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

    /** Checks that the chosen category/brand/material exist. */
    private function validRefs(array $d): bool
    {
        return $this->model->getCategoryById($d['cat'])
            && $this->model->getBrandById($d['brand'])
            && $this->model->getMaterialById($d['material']);
    }

    public function addProduct(array $d): array
    {
        if (!$this->validRefs($d)) {
            return ['success' => false, 'error' => 'Please choose a valid category, brand and material.'];
        }
        $id = $this->model->addProduct($d['cat'], $d['brand'], $d['material'], $d['title'], $d['price'],
                                       $d['stock'], $d['desc'], $d['image'], $d['keywords']);
        return ['success' => true, 'product_id' => $id];
    }

    public function updateProduct(int $id, array $d): array
    {
        if (!$this->model->getProductById($id)) {
            return ['success' => false, 'error' => 'Product not found.'];
        }
        if (!$this->validRefs($d)) {
            return ['success' => false, 'error' => 'Please choose a valid category, brand and material.'];
        }
        $this->model->updateProduct($id, $d['cat'], $d['brand'], $d['material'], $d['title'], $d['price'],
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
        if (!$this->model->deleteProduct($id)) {
            return ['success' => false,
                    'error'   => 'This product appears in past orders, so it is kept for records. Set its stock to 0 to stop selling it.'];
        }
        return ['success' => true, 'image' => $product['product_image']];
    }

    public function getAllProductsAdmin(string $search = ''): array { return $this->model->getAllProductsAdmin($search); }
    public function getLowStock(int $threshold): array             { return $this->model->getLowStock($threshold); }
    public function countProducts(): int                            { return $this->model->countProducts(); }

    // ---- Products (storefront) ---------------------------------------
    public function getProductById(int $id): ?array               { return $this->model->getProductById($id); }
    public function getFeaturedProducts(int $limit = 8): array    { return $this->model->getFeaturedProducts($limit); }
    public function getLatestProducts(int $limit = 8): array      { return $this->model->getLatestProducts($limit); }
    public function getProductsByCategory(int $id): array         { return $this->model->getProductsByCategory($id); }
    public function getProductsByBrand(int $id): array            { return $this->model->getProductsByBrand($id); }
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
