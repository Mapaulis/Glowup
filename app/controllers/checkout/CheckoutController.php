<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/cart/Cart.php';
require_once __DIR__ . '/../../models/order/Order.php';
require_once __DIR__ . '/../../models/user/Address.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

class CheckoutController extends Controller {
    private $cartModel;
    private $orderModel;
    private $addressModel;
    
    public function __construct() {
        parent::__construct();
        
        // Requiere autenticación
        $middleware = new AuthMiddleware();
        $middleware->handle();
        
        $this->cartModel = new Cart();
        $this->orderModel = new Order();
        $this->addressModel = new Address();
    }
    
    /**
     * Página de checkout
     */
    public function index() {
        $userId = $this->session->get('user_id');
        
        // Obtener carrito
        $cart = $this->cartModel->getCart($userId);
        
        if (!$cart) {
            $this->session->flash('error', 'Tu carrito está vacío');
            return $this->redirect(url('/carrito'));
        }
        
        $cartItems = $this->cartModel->getCartItems($cart['id']);
        
        if (empty($cartItems)) {
            $this->session->flash('error', 'Tu carrito está vacío');
            return $this->redirect(url('/carrito'));
        }
        
        // Verificar stock disponible
        $stockIssues = $this->cartItemModel->checkStockAvailability($cart['id']);
        
        if (!empty($stockIssues)) {
            $this->session->flash('error', 'Algunos productos no tienen stock suficiente');
            return $this->redirect(url('/carrito'));
        }
        
        // Obtener direcciones del usuario
        $addresses = $this->addressModel->getUserAddresses($userId);
        $defaultAddress = $this->addressModel->getDefaultAddress($userId);
        
        // Calcular totales
        $subtotal = $this->cartModel->getCartTotal($cart['id']);
        $tax = $subtotal * config('payment.tax_rate', 0.19);
        $shippingCost = 15000; // Costo fijo de envío
        $total = $subtotal + $tax + $shippingCost;
        
        $data = [
            'title' => 'Finalizar Compra',
            'cartItems' => $cartItems,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shippingCost' => $shippingCost,
            'total' => $total
        ];
        
        $this->render('checkout.index', $data);
    }
    
    /**
     * Procesar checkout
     */
    public function process() {
        ValidationMiddleware::validateCsrf();
        
        $userId = $this->session->get('user_id');
        $addressId = $this->request->post('address_id');
        $paymentMethod = $this->request->post('payment_method');
        
        // Validar dirección
        if (!$addressId) {
            $this->session->flash('error', 'Debes seleccionar una dirección de envío');
            return $this->redirect(url('/checkout'));
        }
        
        // Obtener carrito
        $cart = $this->cartModel->getCart($userId);
        $cartItems = $this->cartModel->getCartItems($cart['id']);
        
        if (empty($cartItems)) {
            $this->session->flash('error', 'Tu carrito está vacío');
            return $this->redirect(url('/carrito'));
        }
        
        // Crear orden
        $shippingCost = 15000;
        $orderId = $this->orderModel->createFromCart($userId, $cartItems, $addressId, $paymentMethod, $shippingCost);
        
        if ($orderId) {
            // Limpiar carrito
            $this->cartModel->clearCart($cart['id']);
            
            // Guardar ID de orden en sesión para confirmación
            $this->session->set('last_order_id', $orderId);
            
            // Redirigir a pago o confirmación
            if ($paymentMethod === 'online') {
                return $this->redirect(url('/pago/procesar?order_id=' . $orderId));
            }
            
            return $this->redirect(url('/checkout/confirmacion/' . $orderId));
        }
        
        $this->session->flash('error', 'Error al procesar la orden');
        $this->redirect(url('/checkout'));
    }
    
    /**
     * Página de confirmación
     */
    public function confirmation($orderId) {
        $userId = $this->session->get('user_id');
        
        $order = $this->orderModel->getOrderDetails($orderId);
        
        if (!$order || $order['user_id'] != $userId) {
            $this->session->flash('error', 'Orden no encontrada');
            return $this->redirect(url('/'));
        }
        
        $orderItems = $this->orderModel->getOrderItems($orderId);
        
        $data = [
            'title' => 'Confirmación de Pedido',
            'order' => $order,
            'orderItems' => $orderItems
        ];
        
        $this->render('checkout.confirmation', $data);
    }
}