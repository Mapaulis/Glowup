<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/product/Product.php';
require_once __DIR__ . '/../../models/product/Category.php';
require_once __DIR__ . '/../../models/review/Review.php';

class ProductController extends Controller {
    private $productModel;
    private $categoryModel;
    private $reviewModel;
    
    public function __construct() {
        parent::__construct();
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->reviewModel = new Review();
    }
    
    /**
     * Listar todos los productos
     */
    public function index() {
        $page = $this->request->get('page', 1);
        $perPage = 12;
        
        // Obtener filtros
        $categoryId = $this->request->get('category');
        $minPrice = $this->request->get('min_price');
        $maxPrice = $this->request->get('max_price');
        $sortBy = $this->request->get('sort', 'newest');
        
        $conditions = [];
        
        if ($categoryId) {
            $conditions['category_id'] = $categoryId;
        }
        
        // Obtener productos paginados
        $result = $this->productModel->paginate($page, $perPage, $conditions);
        
        // Obtener categorías para filtros
        $categories = $this->categoryModel->getCategoriesWithCount();
        
        $data = [
            'title' => 'Productos',
            'products' => $result['data'],
            'pagination' => [
                'current_page' => $result['current_page'],
                'total_pages' => $result['total_pages'],
                'per_page' => $result['per_page'],
                'total' => $result['total']
            ],
            'categories' => $categories,
            'filters' => [
                'category' => $categoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'sort' => $sortBy
            ]
        ];
        
        $this->render('product.list', $data);
    }
    
    /**
     * Mostrar detalle del producto
     */
    public function show($id) {
        $product = $this->productModel->getProductDetails($id);
        
        if (!$product) {
            $this->session->flash('error', 'Producto no encontrado');
            return $this->redirect(url('/productos'));
        }
        
        // Obtener imágenes del producto
        $images = $this->productModel->getImages($id);
        
        // Obtener variantes
        $variants = $this->productModel->getVariants($id);
        
        // Obtener reseñas
        $reviews = $this->reviewModel->getProductReviews($id);
        $ratingInfo = $this->reviewModel->getAverageRating($id);
        
        // Obtener productos relacionados
        $relatedProducts = $this->productModel->getRelated($id, $product['category_id']);
        
        $data = [
            'title' => $product['name'],
            'product' => $product,
            'images' => $images,
            'variants' => $variants,
            'reviews' => $reviews,
            'averageRating' => $ratingInfo['average'],
            'totalReviews' => $ratingInfo['total'],
            'relatedProducts' => $relatedProducts
        ];
        
        $this->render('product.detail', $data);
    }
}