<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/product/Product.php';
require_once __DIR__ . '/../../models/product/Category.php';

class SearchController extends Controller {
    private $productModel;
    private $categoryModel;
    
    public function __construct() {
        parent::__construct();
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }
    
    /**
     * Buscar productos
     */
    public function search() {
        $query = $this->request->get('q', '');
        $categoryId = $this->request->get('category');
        $minPrice = $this->request->get('min_price');
        $maxPrice = $this->request->get('max_price');
        
        if (empty($query)) {
            return $this->redirect(url('/productos'));
        }
        
        // Preparar filtros
        $filters = [];
        
        if ($categoryId) {
            $filters['category_id'] = $categoryId;
        }
        
        if ($minPrice) {
            $filters['min_price'] = $minPrice;
        }
        
        if ($maxPrice) {
            $filters['max_price'] = $maxPrice;
        }
        
        // Buscar productos
        $products = $this->productModel->search($query, $filters);
        
        // Obtener categorías para filtros
        $categories = $this->categoryModel->getCategoriesWithCount();
        
        $data = [
            'title' => 'Resultados de búsqueda: ' . e($query),
            'query' => $query,
            'products' => $products,
            'categories' => $categories,
            'resultsCount' => count($products),
            'filters' => $filters
        ];
        
        $this->render('product.search', $data);
    }
}