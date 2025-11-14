<?php

require_once __DIR__ . '/../../core/Model.php';

class Address extends Model {
    protected $table = 'addresses';
    protected $primaryKey = 'id';
    
    /**
     * Crear nueva dirección
     */
    public function createAddress($data) {
        // Si es dirección por defecto, desmarcar las demás
        if (isset($data['is_default']) && $data['is_default'] == 1) {
            $this->clearDefaultAddresses($data['user_id']);
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        return $this->create($data);
    }
    
    /**
     * Actualizar dirección
     */
    public function updateAddress($id, $data) {
        $address = $this->find($id);
        
        if (!$address) {
            return false;
        }
        
        // Si se marca como default, desmarcar las demás
        if (isset($data['is_default']) && $data['is_default'] == 1) {
            $this->clearDefaultAddresses($address['user_id']);
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }
    
    /**
     * Obtener dirección por defecto del usuario
     */
    public function getDefaultAddress($userId) {
        return $this->findWhere([
            'user_id' => $userId,
            'is_default' => 1
        ]);
    }
    
    /**
     * Limpiar direcciones por defecto
     */
    private function clearDefaultAddresses($userId) {
        $sql = "UPDATE {$this->table} SET is_default = 0 WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId);
        return $stmt->execute();
    }
    
    /**
     * Obtener todas las direcciones del usuario
     */
    public function getUserAddresses($userId) {
        return $this->where(['user_id' => $userId]);
    }
}