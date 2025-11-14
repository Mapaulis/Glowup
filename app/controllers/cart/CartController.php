<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/cart/Cart.php';
require_once __DIR__ . '/../../models/cart/CartItem.php';
require_once __DIR__ . '/../../models/product/Product.php';

class CartController extends Controller {
    private $cartModel;
    private $cartItemModel;
    private $productModel;
    
    public function __construct() {
        parent::__construct();
        $this->cartModel = new Cart();
        $this->cartItemModel = new CartItem();
        $this->productModel = new Product();
    }
    
    /**
     * Ver carrito
     */
    public function index() {
        $cart = $this->getOrCreateCart();
        $cartItems = $this->cartModel->getCartItems($cart['id']);
        $cartTotal = $this->cartModel->getCartTotal($cart['id']);
        
        $data = [
            'title' => 'Carrito de Compras',
            'cartItems' => $cartItems,
            'cartTotal' => $cartTotal,
            'itemCount' => $this->cartModel->countItems($cart['id'])
        ];
        
        $this->render('cart.index', $data);
    }
    
    /**
     * Agregar producto al carrito (AJAX)
     */
    public function add() {
        if (!$this->request->isAjax()) {
            return $this->redirect(url('/carrito'));
        }
        
        $productId = $this->request->post('product_id');
        $quantity = (int)$this->request->post('quantity', 1);
        $variantId = $this->request->post('variant_id');
        
        // Validar producto
        $product = $this->productModel->find($productId);
        
        if (!$product) {
            return $this->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }
        
        // Verificar stock
        if (!$this->productModel->hasStock($productId, $quantity)) {
            return $this->json(['success' => false, 'message' => 'Stock insuficiente'], 400);
        }
        
        // Obtener o crear carrito
        $cart = $this->getOrCreateCart();
        
        // Agregar item
        $itemId = $this->cartItemModel->addItem($cart['id'], $productId, $quantity, $variantId);
        
        if ($itemId) {
            $cartTotal = $this->cartModel->getCartTotal($cart['id']);
            $itemCount = $this->cartModel->countItems($cart['id']);
            
            return $this->json([
                'success' => true,
                'message' => 'Producto agregado al carrito',
                'cartTotal' => formatPrice($cartTotal),
                'itemCount' => $itemCount
            ]);
        }
        
        return $this->json(['success' => false, 'message' => 'Error al agregar al carrito'], 500);
    }
    
    /**
     * Actualizar cantidad (AJAX)
     */
    public function update() {
        if (!$this->request->isAjax()) {
            return $this->redirect(url('/carrito'));
        }
        
        $itemId = $this->request->post('item_id');
        $quantity = (int)$this->request->post('quantity');
        
        if ($quantity < 0) {
            return $this->json(['success' => false, 'message' => 'Cantidad inválida'], 400);
        }
        
        // Obtener item
        $item = $this->cartItemModel->find($itemId);
        
        if (!$item) {
            return $this->json(['success' => false, 'message' => 'Item no encontrado'], 404);
        }
        
        // Verificar stock
        if ($quantity > 0 && !$this->productModel->hasStock($item['product_id'], $quantity)) {
            return $this->json(['success' => false, 'message' => 'Stock insuficiente'], 400);
        }
        
        // Actualizar cantidad
        $updated = $this->cartItemModel->updateQuantity($itemId, $quantity);
        
        if ($updated) {
            $cart = $this->getOrCreateCart();
            $cartTotal = $this->cartModel->getCartTotal($cart['id']);
            $itemCount = $this->cartModel->countItems($cart['id']);
            
            return $this->json([
                'success' => true,
                'message' => 'Carrito actualizado',
                'cartTotal' => formatPrice($cartTotal),
                'itemCount' => $itemCount
            ]);
        }
        
        return $this->json(['success' => false, 'message' => 'Error al actualizar'], 500);
    }
    
    /**
     * Eliminar item del carrito (AJAX)
     */
    public function remove() {
        if (!$this->request->isAjax()) {
            return $this->redirect(url('/carrito'));
        }
        
        $itemId = $this->request->post('item_id');
        
        $deleted = $this->cartItemModel->removeItem($itemId);
        
        if ($deleted) {
            $cart = $this->getOrCreateCart();
            $cartTotal = $this->cartModel->getCartTotal($cart['id']);
            $itemCount = $this->cartModel->countItems($cart['id']);
            
            return $this->json([
                'success' => true,
                'message' => 'Producto eliminado del carrito',
                'cartTotal' => formatPrice($cartTotal),
                'itemCount' => $itemCount
            ]);
        }
        
        return $this->json(['success' => false, 'message' => 'Error al eliminar'], 500);
    }
    
    /**
     * Limpiar carrito
     */
    public function clear() {
        ValidationMiddleware::validateCsrf();
        
        $cart = $this->getOrCreateCart();
        $this->cartModel->clearCart($cart['id']);
        
        $this->session->flash('success', 'Carrito limpiado');
        $this->redirect(url('/carrito'));
    }
    
    /**
     * Obtener o crear carrito
     */
    private function getOrCreateCart() {
        $userId = $this->session->get('user_id');
        $sessionId = $this->session->get('cart_session_id');
        
        if (!$sessionId && !$userId) {
            $sessionId = generateToken(16);
            $this->session->set('cart_session_id', $sessionId);
        }
        
        return $this->cartModel->getOrCreateCart($userId, $sessionId);
    }
}