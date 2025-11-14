<?php

class App {
    private $router;
    private $config;
    
    public function __construct() {
        $this->loadEnv();
        $this->loadConfig();
        $this->loadHelpers();
        $this->router = new Router();
    }
    
    /**
     * Cargar variables de entorno
     */
    private function loadEnv() {
        $envFile = __DIR__ . '/../../.env';
        
        if (!file_exists($envFile)) {
            return;
        }
        
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remover comillas
            $value = trim($value, '"\'');
            
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
    
    /**
     * Cargar configuraciones
     */
    private function loadConfig() {
        $this->config = require __DIR__ . '/../../config/app.php';
        
        // Configurar zona horaria
        date_default_timezone_set($this->config['timezone']);
    }
    
    /**
     * Cargar helpers
     */
    private function loadHelpers() {
        $helpersPath = __DIR__ . '/../helpers/';
        $helpers = ['functions.php', 'validations.php', 'security.php', 'format.php'];
        
        foreach ($helpers as $helper) {
            $file = $helpersPath . $helper;
            if (file_exists($file)) {
                require_once $file;
            }
        }
    }
    
    /**
     * Obtener el router
     */
    public function getRouter() {
        return $this->router;
    }
    
    /**
     * Ejecutar la aplicación
     */
    public function run() {
        // Cargar rutas
        require __DIR__ . '/../../routes/web.php';
        
        // Ejecutar router
        $this->router->dispatch();
    }
}