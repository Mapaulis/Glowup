<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/order/Order.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

class OrderController extends Controller {
    private $orderModel;
    
    public function __construct() {
        parent::__construct();
        
        // Requiere autenticación
        $middleware = new AuthMiddleware();
        $middleware->handle();
        
        $this->orderModel = new Order();
    }
    
    /**
     * Ver detalle de la orden
     */
    public function show($id) {
        $userId = $this->session->get('user_id');
        $order = $this->orderModel->getOrderDetails($id);
        
        if (!$order || $order['user_id'] != $userId) {
            $this->session->flash('error', 'Orden no encontrada');
            return $this->redirect(url('/perfil/pedidos'));
        }
        
        $orderItems = $this->orderModel->getOrderItems($id);
        
        $data = [
            'title' => 'Pedido #' . $order['order_number'],
            'order' => $order,
            'orderItems' => $orderItems
        ];
        
        $this->render('order.detail', $data);
    }
    
    /**
     * Rastrear orden
     */
    public function track($id) {
        $userId = $this->session->get('user_id');
        $order = $this->orderModel->getOrderDetails($id);
        
        if (!$order || $order['user_id'] != $userId) {
            $this->session->flash('error', 'Orden no encontrada');
            return $this->redirect(url('/perfil/pedidos'));
        }
        
        $data = [
            'title' => 'Rastrear Pedido',
            'order' => $order
        ];
        
        $this->render('order.tracking', $data);
    }
    
    /**
     * Cancelar orden
     */
    public function cancel($id) {
        ValidationMiddleware::validateCsrf();
        
        $userId = $this->session->get('user_id');
        $order = $this->orderModel->find($id);
        
        if (!$order || $order['user_id'] != $userId) {
            $this->session->flash('error', 'Orden no encontrada');
            return $this->redirect(url('/perfil/pedidos'));
        }
        
        $cancelled = $this->orderModel->cancelOrder($id);
        
        if ($cancelled) {
            $this->session->flash('success', 'Orden cancelada correctamente');
        } else {
            $this->session->flash('error', 'No se puede cancelar esta orden');
        }
        
        $this->redirect(url('/pedidos/' . $id));
    }
}