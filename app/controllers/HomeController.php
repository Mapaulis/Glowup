<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/product/Product.php';
require_once __DIR__ . '/../models/product/Category.php';

class HomeController extends Controller {
    
    /**
     * Página principal
     */
    public function index() {
        $productModel = new Product();
        $categoryModel = new Category();
        
        // Obtener productos destacados
        $featuredProducts = $productModel->getFeatured(8);
        
        // Obtener nuevos productos
        $newProducts = $productModel->getNewArrivals(8);
        
        // Obtener categorías
        $categories = $categoryModel->getCategoriesWithCount();
        
        $data = [
            'title' => 'Inicio - Tienda Online',
            'featuredProducts' => $featuredProducts,
            'newProducts' => $newProducts,
            'categories' => $categories
        ];
        
        $this->render('home', $data);
    }
}