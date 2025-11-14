<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/product/Category.php';
require_once __DIR__ . '/../../models/product/Product.php';

class CategoryController extends Controller {
    private $categoryModel;
    private $productModel;
    
    public function __construct() {
        parent::__construct();
        $this->categoryModel = new Category();
        $this->productModel = new Product();
    }
    
    /**
     * Mostrar productos por categoría
     */
    public function show($id) {
        $page = $this->request->get('page', 1);
        $perPage = 12;
        
        $category = $this->categoryModel->find($id);
        
        if (!$category) {
            $this->session->flash('error', 'Categoría no encontrada');
            return $this->redirect(url('/productos'));
        }
        
        // Obtener productos de la categoría
        $products = $this->productModel->getByCategory($id, $page, $perPage);
        
        // Obtener subcategorías
        $subcategories = $this->categoryModel->getSubcategories($id);
        
        $data = [
            'title' => $category['name'],
            'category' => $category,
            'products' => $products,
            'subcategories' => $subcategories,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage
            ]
        ];
        
        $this->render('product.category', $data);
    }
}