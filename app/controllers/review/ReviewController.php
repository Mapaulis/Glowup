<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/review/Review.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../middleware/ValidationMiddleware.php';

class ReviewController extends Controller {
    private $reviewModel;
    
    public function __construct() {
        parent::__construct();
        
        // Requiere autenticación
        $middleware = new AuthMiddleware();
        $middleware->handle();
        
        $this->reviewModel = new Review();
    }
    
    /**
     * Crear reseña
     */
    public function store($productId) {
        ValidationMiddleware::validateCsrf();
        
        $userId = $this->session->get('user_id');
        $orderId = $this->request->post('order_id');
        $rating = (int)$this->request->post('rating');
        $comment = $this->request->post('comment');
        
        // Validar
        $errors = ValidationMiddleware::validate([
            'rating' => $rating,
            'comment' => $comment
        ], [
            'rating' => 'required|numeric',
            'comment' => 'required|min:10|max:1000'
        ]);
        
        if ($rating < 1 || $rating > 5) {
            $errors['rating'][] = 'La calificación debe ser entre 1 y 5';
        }
        
        if (!empty($errors)) {
            $this->session->flash('errors', $errors);
            return $this->redirect(url('/productos/' . $productId));
        }
        
        // Crear reseña
        $reviewId = $this->reviewModel->createReview($userId, $productId, $orderId, $rating, $comment);
        
        if ($reviewId) {
            $this->session->flash('success', 'Gracias por tu reseña. Será publicada después de ser moderada.');
        } else {
            $this->session->flash('error', 'No puedes reseñar este producto o ya lo has reseñado.');
        }
        
        $this->redirect(url('/productos/' . $productId));
    }
}