<?php

require_once __DIR__ . '/../../core/Model.php';

class CartItem extends Model {
    protected $table = 'cart_items';
    protected $primaryKey = 'id';
    
    /**
     * Agregar item al carrito
     */
    public function addItem($cartId, $productId, $quantity = 1, $variantId = null) {
        // Verificar si el item ya existe
        $existingItem = $this->getItem($cartId, $productId, $variantId);
        
        if ($existingItem) {
            // Actualizar cantidad
            return $this->updateQuantity($existingItem['id'], $existingItem['quantity'] + $quantity);
        }
        
        // Crear nuevo item
        return $this->create([
            'cart_id' => $cartId,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $quantity,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Obtener item específico
     */
    public function getItem($cartId, $productId, $variantId = null) {
        $conditions = [
            'cart_id' => $cartId,
            'product_id' => $productId
        ];
        
        if ($variantId) {
            $conditions['variant_id'] = $variantId;
        }
        
        return $this->findWhere($conditions);
    }
    
    /**
     * Actualizar cantidad
     */
    public function updateQuantity($itemId, $quantity) {
        if ($quantity <= 0) {
            return $this->delete($itemId);
        }
        
        return $this->update($itemId, [
            'quantity' => $quantity,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Remover item del carrito
     */
    public function removeItem($itemId) {
        return $this->delete($itemId);
    }
    
    /**
     * Verificar stock disponible para items del carrito
     */
    public function checkStockAvailability($cartId) {
        $sql = "SELECT ci.id, ci.quantity, p.stock, p.name
                FROM {$this->table} ci
                INNER JOIN products p ON ci.product_id = p.id
                WHERE ci.cart_id = :cart_id
                AND ci.quantity > p.stock";
        
        return $this->query($sql, [':cart_id' => $cartId]);
    }
}