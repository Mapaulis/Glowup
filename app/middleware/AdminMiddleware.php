<?php

class AdminMiddleware {
    private $session;
    
    public function __construct() {
        $this->session = Session::getInstance();
    }
    
    /**
     * Verificar si el usuario es administrador
     */
    public function handle() {
        if (!$this->session->get('user_id')) {
            redirect(url('/login'));
        }
        
        if ($this->session->get('user_role') !== 'admin') {
            // Redirigir a página de acceso denegado
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit();
        }
        
        return true;
    }
}