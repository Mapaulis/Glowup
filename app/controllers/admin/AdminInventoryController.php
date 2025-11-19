<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/product/Product.php';
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../middleware/ValidationMiddleware.php';

class AdminInventoryController extends Controller {
    private $productModel;
    
    public function __construct() {
        parent::__construct();
        
        // Requiere rol de administrador
        $middleware = new AdminMiddleware();
        $middleware->handle();
        
        $this->productModel = new Product();
    }
    
    /**
     * Ver inventario
     */
    public function index() {
        $page = $this->request->get('page', 1);
        $lowStock = $this->request->get('low_stock');
        
        // Productos con bajo stock (menos de 10 unidades)
        if ($lowStock) {
            $sql = "SELECT p.*, c.name as category_name 
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE p.stock < 10
                    AND p.status = 'active'
                    ORDER BY p.stock ASC";
            
            $products = $this->productModel->query($sql);
        } else {
            $result = $this->productModel->paginate($page, 20);
            $products = $result['data'];
        }
        
        $data = [
            'title' => 'Gestión de Inventario - Admin',
            'products' => $products,
            'lowStock' => $lowStock
        ];
        
        $this->render('admin.inventory.index', $data);
    }
    
    /**
     * Actualizar stock
     */
    public function update() {
        ValidationMiddleware::validateCsrf();
        
        $productId = $this->request->post('product_id');
        $stock = $this->request->post('stock');
        $action = $this->request->post('action'); // 'add' o 'set'
        
        $product = $this->productModel->find($productId);
        
        if (!$product) {
            return $this->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }
        
        if ($action === 'add') {
            // Agregar al stock existente
            $newStock = $product['stock'] + (int)$stock;
        } else {
            // Establecer stock específico
            $newStock = (int)$stock;
        }
        
        $updated = $this->productModel->update($productId, [
            'stock' => $newStock,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($updated) {
            return $this->json([
                'success' => true,
                'message' => 'Stock actualizado correctamente',
                'newStock' => $newStock
            ]);
        }
        
        return $this->json(['success' => false, 'message' => 'Error al actualizar'], 500);
    }
}