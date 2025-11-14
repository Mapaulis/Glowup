<?php

require_once __DIR__ . '/../../core/Model.php';

class Product extends Model {
    protected $table = 'products';
    protected $primaryKey = 'id';
    
    /**
     * Obtener productos con categoría
     */
    public function getAllWithCategory() {
        $sql = "SELECT p.*, c.name as category_name 
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.status = 'active'
                ORDER BY p.created_at DESC";
        
        return $this->query($sql);
    }
    
    /**
     * Obtener producto con detalles completos
     */
    public function getProductDetails($id) {
        $sql = "SELECT p.*, c.name as category_name,
                       GROUP_CONCAT(DISTINCT pi.image_url) as images,
                       AVG(r.rating) as average_rating,
                       COUNT(DISTINCT r.id) as total_reviews
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_images pi ON p.id = pi.product_id
                LEFT JOIN reviews r ON p.id = r.product_id
                WHERE p.id = :id
                GROUP BY p.id";
        
        $result = $this->query($sql, [':id' => $id]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Obtener productos por categoría
     */
    public function getByCategory($categoryId, $page = 1, $perPage = 12) {
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT p.*, c.name as category_name,
                       AVG(r.rating) as average_rating
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN reviews r ON p.id = r.product_id
                WHERE p.category_id = :category_id 
                AND p.status = 'active'
                GROUP BY p.id
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Buscar productos
     */
    public function search($query, $filters = []) {
        $sql = "SELECT p.*, c.name as category_name,
                       AVG(r.rating) as average_rating
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN reviews r ON p.id = r.product_id
                WHERE p.status = 'active'
                AND (p.name LIKE :query OR p.description LIKE :query)";
        
        $params = [':query' => "%{$query}%"];
        
        // Filtro por categoría
        if (isset($filters['category_id'])) {
            $sql .= " AND p.category_id = :category_id";
            $params[':category_id'] = $filters['category_id'];
        }
        
        // Filtro por rango de precio
        if (isset($filters['min_price'])) {
            $sql .= " AND p.price >= :min_price";
            $params[':min_price'] = $filters['min_price'];
        }
        
        if (isset($filters['max_price'])) {
            $sql .= " AND p.price <= :max_price";
            $params[':max_price'] = $filters['max_price'];
        }
        
        $sql .= " GROUP BY p.id ORDER BY p.created_at DESC";
        
        return $this->query($sql, $params);
    }
    
    /**
     * Obtener productos destacados
     */
    public function getFeatured($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name,
                       AVG(r.rating) as average_rating
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN reviews r ON p.id = r.product_id
                WHERE p.is_featured = 1 
                AND p.status = 'active'
                GROUP BY p.id
                ORDER BY p.created_at DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener productos nuevos
     */
    public function getNewArrivals($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.status = 'active'
                ORDER BY p.created_at DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener productos relacionados
     */
    public function getRelated($productId, $categoryId, $limit = 4) {
        $sql = "SELECT p.*, c.name as category_name
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.category_id = :category_id
                AND p.id != :product_id
                AND p.status = 'active'
                ORDER BY RAND()
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId);
        $stmt->bindValue(':product_id', $productId);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Verificar stock disponible
     */
    public function hasStock($productId, $quantity = 1) {
        $product = $this->find($productId);
        
        if (!$product) {
            return false;
        }
        
        return $product['stock'] >= $quantity;
    }
    
    /**
     * Reducir stock
     */
    public function reduceStock($productId, $quantity) {
        $sql = "UPDATE {$this->table} 
                SET stock = stock - :quantity 
                WHERE id = :id AND stock >= :quantity";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':quantity', $quantity);
        $stmt->bindValue(':id', $productId);
        
        return $stmt->execute();
    }
    
    /**
     * Incrementar stock
     */
    public function increaseStock($productId, $quantity) {
        $sql = "UPDATE {$this->table} 
                SET stock = stock + :quantity 
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':quantity', $quantity);
        $stmt->bindValue(':id', $productId);
        
        return $stmt->execute();
    }
    
    /**
     * Obtener imágenes del producto
     */
    public function getImages($productId) {
        $sql = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order ASC";
        return $this->query($sql, [':product_id' => $productId]);
    }
    
    /**
     * Obtener variantes del producto
     */
    public function getVariants($productId) {
        $sql = "SELECT * FROM product_variants WHERE product_id = :product_id AND status = 'active'";
        return $this->query($sql, [':product_id' => $productId]);
    }
}