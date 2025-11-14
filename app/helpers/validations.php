<?php

/**
 * Validar email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validar longitud mínima
 */
function validateMinLength($value, $min) {
    return strlen($value) >= $min;
}

/**
 * Validar longitud máxima
 */
function validateMaxLength($value, $max) {
    return strlen($value) <= $max;
}

/**
 * Validar que sea numérico
 */
function validateNumeric($value) {
    return is_numeric($value);
}

/**
 * Validar que sea entero
 */
function validateInteger($value) {
    return filter_var($value, FILTER_VALIDATE_INT) !== false;
}

/**
 * Validar rango numérico
 */
function validateRange($value, $min, $max) {
    return $value >= $min && $value <= $max;
}

/**
 * Validar URL
 */
function validateUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Validar fecha
 */
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Validar teléfono (formato colombiano)
 */
function validatePhone($phone) {
    // Formato: +57 3XX XXX XXXX o 3XXXXXXXXX
    $pattern = '/^(\+57)?3\d{9}$/';
    $phone = preg_replace('/\s+/', '', $phone);
    return preg_match($pattern, $phone);
}

/**
 * Validar contraseña fuerte
 */
function validateStrongPassword($password) {
    // Mínimo 8 caracteres, al menos una mayúscula, una minúscula y un número
    $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/';
    return preg_match($pattern, $password);
}

/**
 * Validar que dos valores coincidan
 */
function validateMatch($value1, $value2) {
    return $value1 === $value2;
}

/**
 * Validar archivo de imagen
 */
function validateImage($file) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($file['tmp_name']);
    
    return in_array($fileType, $allowedTypes);
}

/**
 * Validar tamaño de archivo
 */
function validateFileSize($file, $maxSizeMB = 5) {
    if (!isset($file['size'])) {
        return false;
    }
    
    $maxSizeBytes = $maxSizeMB * 1024 * 1024;
    return $file['size'] <= $maxSizeBytes;
}

/**
 * Validar extensión de archivo
 */
function validateFileExtension($file, $allowedExtensions = []) {
    if (!isset($file['name'])) {
        return false;
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    return in_array($extension, $allowedExtensions);
}

/**
 * Validar NIT/CC colombiano
 */
function validateColombiaNIT($nit) {
    $nit = preg_replace('/[^0-9]/', '', $nit);
    
    if (strlen($nit) < 6 || strlen($nit) > 10) {
        return false;
    }
    
    return true;
}

/**
 * Sanitizar entrada
 */
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitizar email
 */
function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}