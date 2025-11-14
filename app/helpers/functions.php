<?php

/**
 * Obtener la URL base de la aplicación
 */
function url($path = '') {
    $config = require __DIR__ . '/../../config/app.php';
    $baseUrl = rtrim($config['url'], '/');
    return $baseUrl . '/' . ltrim($path, '/');
}

/**
 * Obtener la URL de un asset
 */
function asset($path) {
    return url('public/' . ltrim($path, '/'));
}

/**
 * Redirigir a una URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Redirigir hacia atrás
 */
function back() {
    $referer = $_SERVER['HTTP_REFERER'] ?? url();
    redirect($referer);
}

/**
 * Mostrar y morir (debug)
 */
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}

/**
 * Obtener configuración
 */
function config($key, $default = null) {
    $keys = explode('.', $key);
    $file = array_shift($keys);
    
    $configFile = __DIR__ . '/../../config/' . $file . '.php';
    
    if (!file_exists($configFile)) {
        return $default;
    }
    
    $config = require $configFile;
    
    foreach ($keys as $k) {
        if (!isset($config[$k])) {
            return $default;
        }
        $config = $config[$k];
    }
    
    return $config;
}

/**
 * Obtener sesión
 */
function session($key = null, $default = null) {
    $session = Session::getInstance();
    
    if ($key === null) {
        return $session;
    }
    
    return $session->get($key, $default);
}

/**
 * Obtener usuario autenticado
 */
function auth() {
    $userId = session('user_id');
    
    if (!$userId) {
        return null;
    }
    
    require_once __DIR__ . '/../models/user/User.php';
    $userModel = new User();
    return $userModel->find($userId);
}

/**
 * Verificar si el usuario está autenticado
 */
function isAuth() {
    return session('user_id') !== null;
}

/**
 * Verificar si el usuario es admin
 */
function isAdmin() {
    return session('user_role') === 'admin';
}

/**
 * Obtener mensaje flash
 */
function flash($key) {
    return session()->flash($key);
}

/**
 * Establecer mensaje flash
 */
function setFlash($key, $message) {
    session()->flash($key, $message);
}

/**
 * Generar token CSRF
 */
function csrf_token() {
    return session()->generateCsrfToken();
}

/**
 * Campo de token CSRF para formularios
 */
function csrf_field() {
    $token = csrf_token();
    return '<input type="hidden" name="_token" value="' . $token . '">';
}

/**
 * Escapar HTML
 */
function e($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Generar slug
 */
function slug($text) {
    // Reemplazar caracteres especiales
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    $text = preg_replace('/[^a-zA-Z0-9\-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    $text = trim($text, '-');
    return strtolower($text);
}

/**
 * Obtener valor antiguo de formulario
 */
function old($key, $default = '') {
    return session('old_' . $key, $default);
}

/**
 * Guardar valores antiguos del formulario
 */
function saveOldInput($data) {
    foreach ($data as $key => $value) {
        session()->set('old_' . $key, $value);
    }
}

/**
 * Limpiar valores antiguos del formulario
 */
function clearOldInput() {
    foreach ($_SESSION as $key => $value) {
        if (strpos($key, 'old_') === 0) {
            session()->remove($key);
        }
    }
}

/**
 * Truncar texto
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Pluralizar palabra (español básico)
 */
function pluralize($word, $count) {
    if ($count == 1) {
        return $word;
    }
    
    // Reglas básicas de pluralización en español
    if (substr($word, -1) === 'z') {
        return substr($word, 0, -1) . 'ces';
    }
    
    if (in_array(substr($word, -1), ['a', 'e', 'i', 'o', 'u'])) {
        return $word . 's';
    }
    
    return $word . 'es';
}