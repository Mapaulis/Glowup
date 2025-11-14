<?php

abstract class Controller {
    protected $view;
    protected $request;
    protected $session;
    
    public function __construct() {
        $this->view = new View();
        $this->request = new Request();
        $this->session = Session::getInstance();
    }
    
    /**
     * Renderizar una vista
     */
    protected function render($view, $data = []) {
        return $this->view->render($view, $data);
    }
    
    /**
     * Redireccionar
     */
    protected function redirect($url) {
        header("Location: " . $url);
        exit();
    }
    
    /**
     * Respuesta JSON
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    
    /**
     * Validar CSRF Token
     */
    protected function validateCsrfToken() {
        $token = $this->request->post('_token');
        if (!$this->session->validateCsrfToken($token)) {
            $this->json(['error' => 'Token CSRF inválido'], 403);
        }
    }
    
    /**
     * Verificar si el usuario está autenticado
     */
    protected function requireAuth() {
        if (!$this->session->get('user_id')) {
            $this->redirect('/login');
        }
    }
    
    /**
     * Verificar si el usuario es admin
     */
    protected function requireAdmin() {
        $this->requireAuth();
        if ($this->session->get('user_role') !== 'admin') {
            $this->redirect('/');
        }
    }
}