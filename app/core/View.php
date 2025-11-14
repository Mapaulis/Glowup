<?php

class View {
    private $viewsPath;
    private $data = [];
    
    public function __construct() {
        $config = require __DIR__ . '/../../config/app.php';
        $this->viewsPath = $config['paths']['views'];
    }
    
    /**
     * Renderizar una vista
     */
    public function render($view, $data = []) {
        $this->data = $data;
        extract($data);
        
        $viewFile = $this->viewsPath . '/' . str_replace('.', '/', $view) . '.php';
        
        if (!file_exists($viewFile)) {
            die("Vista no encontrada: {$view}");
        }
        
        ob_start();
        require $viewFile;
        $content = ob_get_clean();
        
        echo $content;
    }
    
    /**
     * Escapar HTML
     */
    public function escape($value) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}