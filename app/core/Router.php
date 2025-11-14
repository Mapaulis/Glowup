<?php

class Router {
    private $routes = [];
    private $notFoundCallback;
    
    /**
     * Agregar ruta GET
     */
    public function get($path, $callback) {
        $this->addRoute('GET', $path, $callback);
    }
    
    /**
     * Agregar ruta POST
     */
    public function post($path, $callback) {
        $this->addRoute('POST', $path, $callback);
    }
    
    /**
     * Agregar ruta PUT
     */
    public function put($path, $callback) {
        $this->addRoute('PUT', $path, $callback);
    }
    
    /**
     * Agregar ruta DELETE
     */
    public function delete($path, $callback) {
        $this->addRoute('DELETE', $path, $callback);
    }
    
    /**
     * Agregar ruta para cualquier método
     */
    public function any($path, $callback) {
        $this->addRoute('GET|POST|PUT|DELETE', $path, $callback);
    }
    
    /**
     * Agregar ruta al array de rutas
     */
    private function addRoute($method, $path, $callback) {
        $path = $this->normalizePath($path);
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'callback' => $callback,
            'pattern' => $this->convertToPattern($path)
        ];
    }
    
    /**
     * Normalizar la ruta
     */
    private function normalizePath($path) {
        $path = trim($path, '/');
        return $path === '' ? '/' : '/' . $path;
    }
    
    /**
     * Convertir ruta a patrón regex
     */
    private function convertToPattern($path) {
        // Convertir {id} a patrón regex
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
    
    /**
     * Ejecutar el router
     */
    public function dispatch() {
        $request = new Request();
        $method = $request->method();
        $uri = $request->uri();
        
        foreach ($this->routes as $route) {
            // Verificar si el método coincide
            if (!$this->methodMatches($route['method'], $method)) {
                continue;
            }
            
            // Verificar si la URI coincide
            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extraer parámetros de la URL
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                return $this->executeCallback($route['callback'], $params);
            }
        }
        
        // Si no se encontró ninguna ruta
        return $this->executeNotFound();
    }
    
    /**
     * Verificar si el método coincide
     */
    private function methodMatches($routeMethod, $requestMethod) {
        return strpos($routeMethod, $requestMethod) !== false;
    }
    
    /**
     * Ejecutar callback
     */
    private function executeCallback($callback, $params = []) {
        if (is_callable($callback)) {
            return call_user_func_array($callback, $params);
        }
        
        if (is_string($callback)) {
            return $this->executeControllerAction($callback, $params);
        }
    }
    
    /**
     * Ejecutar acción del controlador
     */
    private function executeControllerAction($callback, $params = []) {
        list($controller, $method) = explode('@', $callback);
        
        $controllerFile = __DIR__ . '/../controllers/' . $controller . '.php';
        
        if (!file_exists($controllerFile)) {
            die("Controlador no encontrado: {$controller}");
        }
        
        require_once $controllerFile;
        
        if (!class_exists($controller)) {
            die("Clase del controlador no encontrada: {$controller}");
        }
        
        $controllerInstance = new $controller();
        
        if (!method_exists($controllerInstance, $method)) {
            die("Método no encontrado: {$method}");
        }
        
        return call_user_func_array([$controllerInstance, $method], $params);
    }
    
    /**
     * Definir callback para 404
     */
    public function notFound($callback) {
        $this->notFoundCallback = $callback;
    }
    
    /**
     * Ejecutar callback de 404
     */
    private function executeNotFound() {
        http_response_code(404);
        
        if ($this->notFoundCallback) {
            return call_user_func($this->notFoundCallback);
        }
        
        // Vista por defecto de 404
        require __DIR__ . '/../views/errors/404.php';
    }
}