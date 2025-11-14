<?php

class GuestMiddleware {
    private $session;
    
    public function __construct() {
        $this->session = Session::getInstance();
    }
    
    /**
     * Verificar que el usuario NO esté autenticado (para login/register)
     */
    public function handle() {
        if ($this->session->get('user_id')) {
            // Si ya está logueado, redirigir al home
            redirect(url('/'));
        }
        
        return true;
    }
}