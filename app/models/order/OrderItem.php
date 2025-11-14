<?php

require_once __DIR__ . '/../../core/Model.php';

class OrderItem extends Model {
    protected $table = 'order_items';
    protected $primaryKey = 'id';
    
    /**
     * Obtener items por orden
     */
    public function getByOrder($orderId) {
        return $this->where(['order_id' => $orderId]);
    }
    
    /**
     * Obtener total de items
     */
    public function getTotalQuantity($orderId) {
        $sql = "SELECT SUM(quantity) as total FROM {$this->table} WHERE order_id = :order_id";
        $result = $this->query($sql, [':order_id' => $orderId]);
        
        return $result ? (int)$result[0]['total'] : 0;
    }
}