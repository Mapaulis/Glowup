/**
     * Callback de pago exitoso
     */
    public function success() {
        $orderId = $this->request->get('order_id');
        $transactionId = $this->request->get('transaction_id');
        
        if (!$orderId) {
            $this->session->flash('error', 'Información de pago incompleta');
            return $this->redirect(url('/'));
        }
        
        $userId = $this->session->get('user_id');
        $order = $this->orderModel->find($orderId);
        
        if (!$order || $order['user_id'] != $userId) {
            $this->session->flash('error', 'Orden no encontrada');
            return $this->redirect(url('/'));
        }
        
        // Actualizar estado del pago
        $payment = $this->paymentModel->getByOrder($orderId);
        if ($payment) {
            $this->paymentModel->updatePaymentStatus($payment['id'], 'completed', $transactionId);
        }
        
        // Actualizar estado de la orden
        $this->orderModel->updateStatus($orderId, 'processing');
        
        $this->session->flash('success', '¡Pago procesado exitosamente!');
        $this->redirect(url('/checkout/confirmacion/' . $orderId));
    }
    
    /**
     * Callback de pago fallido
     */
    public function error() {
        $orderId = $this->request->get('order_id');
        $errorMessage = $this->request->get('error', 'Error al procesar el pago');
        
        if ($orderId) {
            $payment = $this->paymentModel->getByOrder($orderId);
            if ($payment) {
                $this->paymentModel->updatePaymentStatus($payment['id'], 'failed');
            }
        }
        
        $this->session->flash('error', $errorMessage);
        $this->redirect(url('/checkout'));
    }
}