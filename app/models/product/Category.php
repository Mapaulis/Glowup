<?php

require_once __DIR__ . '/../../core/Model.php';

class Category extends Model {
    protected $table = 'categories';
    protected $primaryKey = 'id';
    
    /**
     * Obtener categorías activas
     */
    public function getActive() {
        return $this->where(['status' => 'active']);
    }
    
    /**
     * Obtener categorías con conteo de productos
     */
    public function getCategoriesWithCount() {
        $sql = "SELECT c.*, COUNT(p.id) as product_count
                FROM {$this->table} c
                LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
                WHERE c.status = 'active'
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.name ASC";
        
        return $this->query($sql);
    }
    
    /**
     * Obtener categoría con productos
     */
    public function getCategoryWithProducts($id, $page = 1, $perPage = 12) {
        $category = $this->find($id);
        
        if (!$category) {
            return null;
        }
        
        require_once __DIR__ . '/Product.php';
        $productModel = new Product();
        
        $products = $productModel->getByCategory($id, $page, $perPage);
        $category['products'] = $products;
        
        return $category;
    }
    
    /**
     * Obtener categorías padre (nivel superior)
     */
    public function getParentCategories() {
        return $this->where(['parent_id' => null, 'status' => 'active']);
    }
    
    /**
     * Obtener subcategorías
     */
    public function getSubcategories($parentId) {
        return $this->where(['parent_id' => $parentId, 'status' => 'active']);
    }
    
    /**
     * Obtener árbol de categorías
     */
    public function getCategoryTree() {
        $categories = $this->getActive();
        $tree = [];
        
        foreach ($categories as $category) {
            if ($category['parent_id'] === null) {
                $category['children'] = $this->getSubcategories($category['id']);
                $tree[] = $category;
            }
        }
        
        return $tree;
    }
}