<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/order/Order.php';
require_once __DIR__ . '/../../models/product/Product.php';
require_once __DIR__ . '/../../models/user/User.php';
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';

class AdminReportController extends Controller {
    private $orderModel;
    private $productModel;
    private $userModel;
    
    public function __construct() {
        parent::__construct();
        
        // Requiere rol de administrador
        $middleware = new AdminMiddleware();
        $middleware->handle();
        
        $this->orderModel = new Order();
        $this->productModel = new Product();
        $this->userModel = new User();
    }
    
    /**
     * Reporte de ventas
     */
    public function sales() {
        $startDate = $this->request->get('start_date', date('Y-m-01'));
        $endDate = $this->request->get('end_date', date('Y-m-d'));
        
        // Estadísticas generales
        $stats = $this->orderModel->getOrderStats($startDate, $endDate);
        
        // Ventas por día
        $salesByDay = $this->orderModel->query(
            "SELECT DATE(created_at) as date, 
                    COUNT(*) as orders,
                    SUM(total) as revenue
             FROM orders
             WHERE created_at BETWEEN :start_date AND :end_date
             GROUP BY DATE(created_at)
             ORDER BY date ASC",
            [':start_date' => $startDate, ':end_date' => $endDate]
        );
        
        // Ventas por categoría
        $salesByCategory = $this->productModel->query(
            "SELECT c.name, 
                    COUNT(DISTINCT o.id) as orders,
                    SUM(oi.quantity) as units_sold,
                    SUM(oi.subtotal) as revenue
             FROM categories c
             INNER JOIN products p ON c.id = p.category_id
             INNER JOIN order_items oi ON p.id = oi.product_id
             INNER JOIN orders o ON oi.order_id = o.id
             WHERE o.created_at BETWEEN :start_date AND :end_date
             GROUP BY c.id
             ORDER BY revenue DESC",
            [':start_date' => $startDate, ':end_date' => $endDate]
        );
        
        $data = [
            'title' => 'Reporte de Ventas - Admin',
            'stats' => $stats,
            'salesByDay' => $salesByDay,
            'salesByCategory' => $salesByCategory,
            'startDate' => $startDate,
            'endDate' => $endDate
        ];
        
        $this->render('admin.reports.sales', $data);
    }
    
    /**
     * Reporte de productos
     */
    public function products() {
        // Productos más vendidos
        $topProducts = $this->productModel->query(
            "SELECT p.id, p.name, p.price, p.stock,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.subtotal) as revenue
             FROM products p
             INNER JOIN order_items oi ON p.id = oi.product_id
             INNER JOIN orders o ON oi.order_id = o.id
             WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY p.id
             ORDER BY total_sold DESC
             LIMIT 20"
        );
        
        // Productos sin ventas
        $noSales = $this->productModel->query(
            "SELECT p.id, p.name, p.price, p.stock, p.created_at
             FROM products p
             LEFT JOIN order_items oi ON p.id = oi.product_id
             WHERE oi.id IS NULL
             AND p.status = 'active'
             ORDER BY p.created_at DESC
             LIMIT 20"
        );
        
        // Productos con bajo stock
        $lowStock = $this->productModel->query(
            "SELECT p.id, p.name, p.stock, p.price, c.name as category_name
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE p.stock < 10
             AND p.status = 'active'
             ORDER BY p.stock ASC
             LIMIT 20"
        );
        
        $data = [
            'title' => 'Reporte de Productos - Admin',
            'topProducts' => $topProducts,
            'noSales' => $noSales,
            'lowStock' => $lowStock
        ];
        
        $this->render('admin.reports.products', $data);
    }
    
    /**
     * Reporte de clientes
     */
    public function customers() {
        // Clientes con más compras
        $topCustomers = $this->userModel->query(
            "SELECT u.id, u.name, u.email,
                    COUNT(o.id) as total_orders,
                    SUM(o.total) as total_spent,
                    MAX(o.created_at) as last_order
             FROM users u
             INNER JOIN orders o ON u.id = o.user_id
             GROUP BY u.id
             ORDER BY total_spent DESC
             LIMIT 20"
        );
        
        // Nuevos clientes del mes
        $newCustomers = $this->userModel->query(
            "SELECT u.id, u.name, u.email, u.created_at,
                    COUNT(o.id) as orders,
                    COALESCE(SUM(o.total), 0) as total_spent
             FROM users u
             LEFT JOIN orders o ON u.id = o.user_id
             WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             AND u.role = 'customer'
             GROUP BY u.id
             ORDER BY u.created_at DESC
             LIMIT 20"
        );
        
        // Clientes inactivos (sin compras en 90 días)
        $inactiveCustomers = $this->userModel->query(
            "SELECT u.id, u.name, u.email,
                    MAX(o.created_at) as last_order,
                    COUNT(o.id) as total_orders
             FROM users u
             INNER JOIN orders o ON u.id = o.user_id
             WHERE u.role = 'customer'
             GROUP BY u.id
             HAVING MAX(o.created_at) < DATE_SUB(NOW(), INTERVAL 90 DAY)
             ORDER BY last_order DESC
             LIMIT 20"
        );
        
        $data = [
            'title' => 'Reporte de Clientes - Admin',
            'topCustomers' => $topCustomers,
            'newCustomers' => $newCustomers,
            'inactiveCustomers' => $inactiveCustomers
        ];
        
        $this->render('admin.reports.customers', $data);
    }
}