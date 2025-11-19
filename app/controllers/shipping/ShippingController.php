<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/order/Order.php';

class ShippingController extends Controller {
    private $orderModel;
    
    public function __construct() {
        parent::__construct();
        $this->orderModel = new Order();
    }
    
    /**
     * Calcular costo de envío (AJAX)
     */
    public function calculateShipping() {
        if (!$this->request->isAjax()) {
            return $this->json(['success' => false, 'message' => 'Petición inválida'], 400);
        }
        
        $city = $this->request->post('city');
        $state = $this->request->post('state');
        $postalCode = $this->request->post('postal_code');
        
        // Lógica de cálculo de envío
        $shippingCost = $this->calculateShippingCost($city, $state);
        
        return $this->json([
            'success' => true,
            'shippingCost' => $shippingCost,
            'formattedCost' => formatPrice($shippingCost),
            'estimatedDays' => $this->getEstimatedDeliveryDays($city)
        ]);
    }
    
    /**
     * Calcular costo de envío según ubicación
     */
    private function calculateShippingCost($city, $state) {
        // Costos base por región
        $regionalCosts = [
            'Bogotá' => 10000,
            'Medellín' => 15000,
            'Cali' => 15000,
            'Barranquilla' => 20000,
            'Cartagena' => 20000,
        ];
        
        // Si la ciudad está en la lista, usar ese costo
        if (isset($regionalCosts[$city])) {
            return $regionalCosts[$city];
        }
        
        // Costo por defecto para otras ciudades
        return 25000;
    }
    
    /**
     * Obtener días estimados de entrega
     */
    private function getEstimatedDeliveryDays($city) {
        $deliveryTimes = [
            'Bogotá' => '2-3 días',
            'Medellín' => '3-4 días',
            'Cali' => '3-4 días',
            'Barranquilla' => '4-5 días',
            'Cartagena' => '4-5 días',
        ];
        
        return $deliveryTimes[$city] ?? '5-7 días';
    }
    
    /**
     * Webhook para actualización de tracking
     */
    public function trackingWebhook() {
        $trackingNumber = $this->request->post('tracking_number');
        $status = $this->request->post('status');
        $orderId = $this->request->post('order_id');
        
        // Actualizar estado de la orden
        if ($orderId && $status) {
            $orderStatus = $this->mapTrackingStatus($status);
            $this->orderModel->updateStatus($orderId, $orderStatus);
        }
        
        return $this->json(['success' => true]);
    }
    
    /**
     * Mapear estado de tracking a estado de orden
     */
    private function mapTrackingStatus($trackingStatus) {
        $statusMap = [
            'in_transit' => 'shipped',
            'out_for_delivery' => 'shipped',
            'delivered' => 'delivered',
            'failed_delivery' => 'processing',
        ];
        
        return $statusMap[$trackingStatus] ?? 'processing';
    }
}