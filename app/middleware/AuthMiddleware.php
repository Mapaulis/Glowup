<?php

class AuthMiddleware {
    private $session;
    
    public function __construct() {
        $this->session = Session::getInstance();
    }
    
    /**
     * Verificar si el usuario está autenticado
     */
    public function handle() {
        if (!$this->session->get('user_id')) {
            // Guardar URL intentada para redireccionar después del login
            $this->session->set('intended_url', $_SERVER['REQUEST_URI']);
            redirect(url('/login'));
        }
        
        return true;
    }
    
    /**
     * Verificar autenticación para AJAX
     */
    public function handleAjax() {
        if (!$this->session->get('user_id')) {
            http_response_code(401);
            echo json_encode(['error' => 'No autenticado']);
            exit();
        }
        
        return true;
    }
}