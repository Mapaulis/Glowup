<?php

require_once __DIR__ . '/../../core/Model.php';

class Review extends Model {
    protected $table = 'reviews';
    protected $primaryKey = 'id';
    
    /**
     * Crear reseña
     */
    public function createReview($userId, $productId, $orderId, $rating, $comment) {
        // Verificar que el usuario haya comprado el producto
        if (!$this->userHasPurchased($userId, $productId, $orderId)) {
            return false;
        }
        
        // Verificar que no haya reseñado ya este producto en esta orden
        if ($this->hasReviewed($userId, $productId, $orderId)) {
            return false;
        }
        
        return $this->create([
            'user_id' => $userId,
            'product_id' => $productId,
            'order_id' => $orderId,
            'rating' => $rating,
            'comment' => $comment,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Verificar si el usuario compró el producto
     */
    private function userHasPurchased($userId, $productId, $orderId) {
        $sql = "SELECT COUNT(*) as count
                FROM order_items oi
                INNER JOIN orders o ON oi.order_id = o.id
                WHERE o.user_id = :user_id
                AND o.id = :order_id
                AND oi.product_id = :product_id
                AND o.status = 'delivered'";
        
        $result = $this->query($sql, [
            ':user_id' => $userId,
            ':order_id' => $orderId,
            ':product_id' => $productId
        ]);
        
        return $result && $result[0]['count'] > 0;
    }
    
    /**
     * Verificar si ya ha reseñado
     */
    private function hasReviewed($userId, $productId, $orderId) {
        $existing = $this->findWhere([
            'user_id' => $userId,
            'product_id' => $productId,
            'order_id' => $orderId
        ]);
        
        return $existing !== null;
    }
    
    /**
     * Obtener reseñas del producto
     */
    public function getProductReviews($productId, $status = 'approved') {
        $sql = "SELECT r.*, u.name as user_name
                FROM {$this->table} r
                INNER JOIN users u ON r.user_id = u.id
                WHERE r.product_id = :product_id
                AND r.status = :status
                ORDER BY r.created_at DESC";
        
        return $this->query($sql, [
            ':product_id' => $productId,
            ':status' => $status
        ]);
    }
    
    /**
     * Obtener promedio de calificación
     */
    public function getAverageRating($productId) {
        $sql = "SELECT AVG(rating) as average, COUNT(*) as total
                FROM {$this->table}
                WHERE product_id = :product_id
                AND status = 'approved'";
        
        $result = $this->query($sql, [':product_id' => $productId]);
        return $result ? $result[0] : ['average' => 0, 'total' => 0];
    }
    
    /**
     * Aprobar reseña
     */
    public function approve($reviewId) {
        return $this->update($reviewId, [
            'status' => 'approved',
            'approved_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Rechazar reseña
     */
    public function reject($reviewId) {
        return $this->update($reviewId, ['status' => 'rejected']);
    }
    
    /**
     * Obtener reseñas pendientes de moderación
     */
    public function getPending() {
        return $this->where(['status' => 'pending']);
    }
}