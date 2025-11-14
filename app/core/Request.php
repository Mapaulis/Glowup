<?php

class Request {
    private $method;
    private $uri;
    private $params;
    
    public function __construct() {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->uri = $this->parseUri();
        $this->params = $this->parseParams();
    }
    
    /**
     * Obtener el método HTTP
     */
    public function method() {
        return $this->method;
    }
    
    /**
     * Obtener la URI
     */
    public function uri() {
        return $this->uri;
    }
    
    /**
     * Parsear la URI
     */
    private function parseUri() {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remover la carpeta base si existe
        $scriptName = dirname($_SERVER['SCRIPT_NAME']);
        if ($scriptName !== '/') {
            $uri = str_replace($scriptName, '', $uri);
        }
        
        return rtrim($uri, '/') ?: '/';
    }
    
    /**
     * Parsear parámetros
     */
    private function parseParams() {
        return array_merge($_GET, $_POST);
    }
    
    /**
     * Obtener parámetro GET
     */
    public function get($key, $default = null) {
        return $_GET[$key] ?? $default;
    }
    
    /**
     * Obtener parámetro POST
     */
    public function post($key, $default = null) {
        return $_POST[$key] ?? $default;
    }
    
    /**
     * Obtener todos los parámetros POST
     */
    public function all() {
        return $this->params;
    }
    
    /**
     * Verificar si es una petición AJAX
     */
    public function isAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Obtener archivo subido
     */
    public function file($key) {
        return $_FILES[$key] ?? null;
    }
    
    /**
     * Validar datos
     */
    public function validate($rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $ruleArray = explode('|', $rule);
            $value = $this->post($field);
            
            foreach ($ruleArray as $r) {
                if ($r === 'required' && empty($value)) {
                    $errors[$field][] = "El campo {$field} es requerido";
                }
                
                if (strpos($r, 'min:') === 0) {
                    $min = (int)substr($r, 4);
                    if (strlen($value) < $min) {
                        $errors[$field][] = "El campo {$field} debe tener al menos {$min} caracteres";
                    }
                }
                
                if (strpos($r, 'max:') === 0) {
                    $max = (int)substr($r, 4);
                    if (strlen($value) > $max) {
                        $errors[$field][] = "El campo {$field} no debe tener más de {$max} caracteres";
                    }
                }
                
                if ($r === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "El campo {$field} debe ser un email válido";
                }
                
                if ($r === 'numeric' && !is_numeric($value)) {
                    $errors[$field][] = "El campo {$field} debe ser numérico";
                }
            }
        }
        
        return $errors;
    }
}