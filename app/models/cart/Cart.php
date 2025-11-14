<?php

require_once __DIR__ . '/../../core/Model.php';

class Cart extends Model {
    protected $table = 'cart';
    protected $primaryKey = 'id';
    
    /**
     * Obtener carrito del usuario o sesión
     */
    public function getCart($userId = null, $sessionId = null) {
        if ($userId) {
            $conditions = ['user_id' => $userId];
        } else {
            $conditions = ['session_id' => $sessionId];
        }
        
        return $this->findWhere($conditions);
    }
    
    /**
     * Obtener o crear carrito
     */
    public function getOrCreateCart($userId = null, $sessionId = null) {
        $cart = $this->getCart($userId, $sessionId);
        
        if (!$cart) {
            $cartId = $this->create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            return $this->find($cartId);
        }
        
        return $cart;
    }
    
    /**
     * Obtener items del carrito con detalles de productos
     */
    public function getCartItems($cartId) {
        $sql = "SELECT ci.*, p.name, p.price, p.image_url, p.stock, p.slug,
                       (ci.quantity * p.price) as subtotal
                FROM cart_items ci
                INNER JOIN products p ON ci.product_id = p.id
                WHERE ci.cart_id = :cart_id
                AND p.status = 'active'";
        
        return $this->query($sql, [':cart_id' => $cartId]);
    }
    
    /**
     * Calcular total del carrito
     */
    public function getCartTotal($cartId) {
        $items = $this->getCartItems($cartId);
        $total = 0;
        
        foreach ($items as $item) {
            $total += $item['subtotal'];
        }
        
        return $total;
    }
    
    /**
     * Contar items en el carrito
     */
    public function countItems($cartId) {
        $sql = "SELECT SUM(quantity) as total FROM cart_items WHERE cart_id = :cart_id";
        $result = $this->query($sql, [':cart_id' => $cartId]);
        
        return $result ? (int)$result[0]['total'] : 0;
    }
    
    /**
     * Limpiar carrito
     */
    public function clearCart($cartId) {
        $sql = "DELETE FROM cart_items WHERE cart_id = :cart_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':cart_id', $cartId);
        return $stmt->execute();
    }
    
    /**
     * Transferir carrito de sesión a usuario
     */
    public function transferToUser($sessionId, $userId) {
        $sql = "UPDATE {$this->table} 
                SET user_id = :user_id, session_id = NULL 
                WHERE session_id = :session_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':session_id', $sessionId);
        
        return $stmt->execute();
    }
    
    /**
     * Eliminar carritos antiguos (más de 30 días)
     */
    public function deleteOldCarts() {
        $sql = "DELETE FROM {$this->table} 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND user_id IS NULL";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute();
    }
}