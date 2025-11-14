<?php

require_once __DIR__ . '/../../core/Model.php';

class User extends Model {
    protected $table = 'users';
    protected $primaryKey = 'id';
    
    /**
     * Crear un nuevo usuario
     */
    public function createUser($data) {
        $data['password'] = hashPassword($data['password']);
        $data['created_at'] = date('Y-m-d H:i:s');
        
        return $this->create($data);
    }
    
    /**
     * Buscar usuario por email
     */
    public function findByEmail($email) {
        return $this->findWhere(['email' => $email]);
    }
    
    /**
     * Verificar credenciales de login
     */
    public function verifyLogin($email, $password) {
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return false;
        }
        
        if (!verifyPassword($password, $user['password'])) {
            return false;
        }
        
        return $user;
    }
    
    /**
     * Actualizar último login
     */
    public function updateLastLogin($userId) {
        return $this->update($userId, [
            'last_login' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Obtener pedidos del usuario
     */
    public function getOrders($userId) {
        $sql = "SELECT o.*, 
                       COUNT(oi.id) as total_items,
                       SUM(oi.quantity * oi.price) as total_amount
                FROM orders o
                LEFT JOIN order_items oi ON o.id = oi.order_id
                WHERE o.user_id = :user_id
                GROUP BY o.id
                ORDER BY o.created_at DESC";
        
        return $this->query($sql, [':user_id' => $userId]);
    }
    
    /**
     * Obtener direcciones del usuario
     */
    public function getAddresses($userId) {
        $sql = "SELECT * FROM addresses WHERE user_id = :user_id ORDER BY is_default DESC";
        return $this->query($sql, [':user_id' => $userId]);
    }
    
    /**
     * Verificar si el email ya existe
     */
    public function emailExists($email, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email AND id != :id";
            $result = $this->query($sql, [':email' => $email, ':id' => $excludeId]);
        } else {
            $result = $this->where(['email' => $email]);
        }
        
        return !empty($result);
    }
}