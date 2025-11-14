<?php

require_once __DIR__ . '/../../core/Model.php';

class Order extends Model {
    protected $table = 'orders';
    protected $primaryKey = 'id';
    
    /**
     * Crear pedido desde carrito
     */
    public function createFromCart($userId, $cartItems, $shippingAddressId, $paymentMethodId, $shippingCost = 0) {
        // Calcular totales
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += $item['subtotal'];
        }
        
        $tax = $subtotal * config('payment.tax_rate', 0.19);
        $total = $subtotal + $tax + $shippingCost;
        
        // Generar número de orden único
        $orderNumber = $this->generateOrderNumber();
        
        // Crear orden
        $orderId = $this->create([
            'order_number' => $orderNumber,
            'user_id' => $userId,
            'status' => 'pending',
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping_cost' => $shippingCost,
            'total' => $total,
            'shipping_address_id' => $shippingAddressId,
            'payment_method_id' => $paymentMethodId,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Crear items de la orden
        require_once __DIR__ . '/OrderItem.php';
        $orderItemModel = new OrderItem();
        
        foreach ($cartItems as $item) {
            $orderItemModel->create([
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'variant_id' => $item['variant_id'] ?? null,
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'subtotal' => $item['subtotal']
            ]);
            
            // Reducir stock
            require_once __DIR__ . '/../product/Product.php';
            $productModel = new Product();
            $productModel->reduceStock($item['product_id'], $item['quantity']);
        }
        
        return $orderId;
    }
    
    /**
     * Generar número de orden único
     */
    private function generateOrderNumber() {
        $prefix = 'ORD';
        $date = date('Ymd');
        $random = strtoupper(substr(md5(uniqid()), 0, 6));
        
        return $prefix . '-' . $date . '-' . $random;
    }
    
    /**
     * Obtener orden con detalles completos
     */
    public function getOrderDetails($orderId) {
        $sql = "SELECT o.*, 
                       u.name as user_name, u.email as user_email,
                       a.full_name, a.address, a.city, a.state, a.postal_code, a.phone,
                       pm.name as payment_method_name
                FROM {$this->table} o
                INNER JOIN users u ON o.user_id = u.id
                LEFT JOIN addresses a ON o.shipping_address_id = a.id
                LEFT JOIN payment_methods pm ON o.payment_method_id = pm.id
                WHERE o.id = :id";
        
        $result = $this->query($sql, [':id' => $orderId]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Obtener items de la orden
     */
    public function getOrderItems($orderId) {
        $sql = "SELECT oi.*, p.name, p.image_url, p.slug
                FROM order_items oi
                INNER JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = :order_id";
        
        return $this->query($sql, [':order_id' => $orderId]);
    }
    
    /**
     * Actualizar estado de la orden
     */
    public function updateStatus($orderId, $status) {
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'];
        
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Si el estado es entregado, marcar fecha
        if ($status === 'delivered') {
            $data['delivered_at'] = date('Y-m-d H:i:s');
        }
        
        return $this->update($orderId, $data);
    }
    
    /**
     * Cancelar orden
     */
    public function cancelOrder($orderId) {
        $order = $this->find($orderId);
        
        if (!$order) {
            return false;
        }
        
        // Solo se puede cancelar si está pendiente o procesando
        if (!in_array($order['status'], ['pending', 'processing'])) {
            return false;
        }
        
        // Restaurar stock
        $items = $this->getOrderItems($orderId);
        require_once __DIR__ . '/../product/Product.php';
        $productModel = new Product();
        
        foreach ($items as $item) {
            $productModel->increaseStock($item['product_id'], $item['quantity']);
        }
        
        // Actualizar estado
        return $this->updateStatus($orderId, 'cancelled');
    }
    
    /**
     * Obtener órdenes del usuario
     */
    public function getUserOrders($userId, $page = 1, $perPage = 10) {
        return $this->paginate($page, $perPage, ['user_id' => $userId]);
    }
    
    /**
     * Buscar orden por número
     */
    public function findByOrderNumber($orderNumber) {
        return $this->findWhere(['order_number' => $orderNumber]);
    }
    
    /**
     * Obtener estadísticas de órdenes
     */
    public function getOrderStats($startDate = null, $endDate = null) {
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(total) as total_revenue,
                    AVG(total) as average_order_value,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders
                FROM {$this->table}
                WHERE 1=1";
        
        $params = [];
        
        if ($startDate) {
            $sql .= " AND created_at >= :start_date";
            $params[':start_date'] = $startDate;
        }
        
        if ($endDate) {
            $sql .= " AND created_at <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $result = $this->query($sql, $params);
        return $result ? $result[0] : null;
    }
}