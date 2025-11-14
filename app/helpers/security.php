<?php

/**
 * Hashear contraseña
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verificar contraseña
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generar token aleatorio
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Encriptar datos
 */
function encrypt($data, $key = null) {
    if ($key === null) {
        $key = config('app.security.encryption_key', 'default-key-change-this');
    }
    
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
    
    return base64_encode($encrypted . '::' . $iv);
}

/**
 * Desencriptar datos
 */
function decrypt($data, $key = null) {
    if ($key === null) {
        $key = config('app.security.encryption_key', 'default-key-change-this');
    }
    
    list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
    
    return openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv);
}

/**
 * Prevenir XSS
 */
function xssClean($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = xssClean($value);
        }
        return $data;
    }
    
    $data = str_replace(['<', '>'], ['&lt;', '&gt;'], $data);
    return $data;
}

/**
 * Validar origen de petición (CSRF)
 */
function validateOrigin() {
    if (!isset($_SERVER['HTTP_REFERER'])) {
        return false;
    }
    
    $referer = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
    $host = $_SERVER['HTTP_HOST'];
    
    return $referer === $host;
}

/**
 * Limitar intentos de login
 */
function checkLoginAttempts($identifier, $maxAttempts = 5, $lockoutTime = 900) {
    $session = Session::getInstance();
    $attempts = $session->get('login_attempts_' . $identifier, 0);
    $lockoutUntil = $session->get('lockout_until_' . $identifier, 0);
    
    if (time() < $lockoutUntil) {
        $remainingTime = ceil(($lockoutUntil - time()) / 60);
        return [
            'allowed' => false,
            'message' => "Demasiados intentos fallidos. Intenta de nuevo en {$remainingTime} minutos."
        ];
    }
    
    if ($attempts >= $maxAttempts) {
        $session->set('lockout_until_' . $identifier, time() + $lockoutTime);
        return [
            'allowed' => false,
            'message' => "Demasiados intentos fallidos. Cuenta bloqueada por 15 minutos."
        ];
    }
    
    return ['allowed' => true];
}

/**
 * Registrar intento de login fallido
 */
function registerFailedLogin($identifier) {
    $session = Session::getInstance();
    $attempts = $session->get('login_attempts_' . $identifier, 0);
    $session->set('login_attempts_' . $identifier, $attempts + 1);
}

/**
 * Limpiar intentos de login
 */
function clearLoginAttempts($identifier) {
    $session = Session::getInstance();
    $session->remove('login_attempts_' . $identifier);
    $session->remove('lockout_until_' . $identifier);
}

/**
 * Generar nombre de archivo seguro
 */
function safeFilename($filename) {
    $info = pathinfo($filename);
    $name = $info['filename'];
    $ext = isset($info['extension']) ? '.' . $info['extension'] : '';
    
    // Limpiar nombre
    $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
    $name = substr($name, 0, 50);
    
    // Agregar timestamp para unicidad
    $name = $name . '_' . time();
    
    return $name . $ext;
}