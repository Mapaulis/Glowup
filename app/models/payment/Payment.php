<?php

require_once __DIR__ . '/../../core/Model.php';

class Payment extends Model {
    protected $table = 'payments';
    protected $primaryKey = 'id';
    
    /**
     * Crear registro de pago
     */
    public function createPayment($orderId, $amount, $method, $transactionId = null) {
        return $this->create([
            'order_id' => $orderId,
            'amount' => $amount,
            'payment_method' => $method,
            'transaction_id' => $transactionId,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Actualizar estado del pago
     */
    public function updatePaymentStatus($paymentId, $status, $transactionId = null) {
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($transactionId) {
            $data['transaction_id'] = $transactionId;
        }
        
        if ($status === 'completed') {
            $data['paid_at'] = date('Y-m-d H:i:s');
        }
        
        return $this->update($paymentId, $data);
    }
    
    /**
     * Obtener pago por orden
     */
    public function getByOrder($orderId) {
        return $this->findWhere(['order_id' => $orderId]);
    }
    
    /**
     * Obtener pago por ID de transacción
     */
    public function getByTransactionId($transactionId) {
        return $this->findWhere(['transaction_id' => $transactionId]);
    }
    
    /**
     * Procesar reembolso
     */
    public function processRefund($paymentId, $amount = null) {
        $payment = $this->find($paymentId);
        
        if (!$payment || $payment['status'] !== 'completed') {
            return false;
        }
        
        $refundAmount = $amount ?? $payment['amount'];
        
        return $this->update($paymentId, [
            'status' => 'refunded',
            'refund_amount' => $refundAmount,
            'refunded_at' => date('Y-m-d H:i:s')
        ]);
    }
}