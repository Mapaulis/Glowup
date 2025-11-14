<?php

class Session {
    private static $instance = null;
    
    private function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Establecer un valor en la sesión
     */
    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    /**
     * Obtener un valor de la sesión
     */
    public function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Verificar si existe una clave
     */
    public function has($key) {
        return isset($_SESSION[$key]);
    }
    
    /**
     * Eliminar un valor de la sesión
     */
    public function remove($key) {
        unset($_SESSION[$key]);
    }
    
    /**
     * Limpiar toda la sesión
     */
    public function clear() {
        session_unset();
    }
    
    /**
     * Destruir la sesión
     */
    public function destroy() {
        session_destroy();
    }
    
    /**
     * Flash messages
     */
    public function flash($key, $value = null) {
        if ($value === null) {
            $value = $this->get($key);
            $this->remove($key);
            return $value;
        }
        
        $this->set($key, $value);
    }
    
    /**
     * Generar token CSRF
     */
    public function generateCsrfToken() {
        if (!$this->has('_token')) {
            $this->set('_token', bin2hex(random_bytes(32)));
        }
        return $this->get('_token');
    }
    
    /**
     * Validar token CSRF
     */
    public function validateCsrfToken($token) {
        return $this->get('_token') === $token;
    }
    
    /**
     * Regenerar ID de sesión
     */
    public function regenerate() {
        session_regenerate_id(true);
    }
}