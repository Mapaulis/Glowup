<?php

/**
 * Formatear precio en pesos colombianos
 */
function formatPrice($amount) {
    return '$' . number_format($amount, 0, ',', '.');
}

/**
 * Formatear número
 */
function formatNumber($number, $decimals = 0) {
    return number_format($number, $decimals, ',', '.');
}

/**
 * Formatear fecha
 */
function formatDate($date, $format = 'd/m/Y') {
    if (is_string($date)) {
        $date = new DateTime($date);
    }
    
    if (!$date instanceof DateTime) {
        return '';
    }
    
    return $date->format($format);
}

/**
 * Formatear fecha y hora
 */
function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    return formatDate($datetime, $format);
}

/**
 * Tiempo relativo (hace X tiempo)
 */
function timeAgo($datetime) {
    if (is_string($datetime)) {
        $datetime = new DateTime($datetime);
    }
    
    $now = new DateTime();
    $diff = $now->diff($datetime);
    
    if ($diff->y > 0) {
        return $diff->y . ' ' . pluralize('año', $diff->y);
    }
    
    if ($diff->m > 0) {
        return $diff->m . ' ' . pluralize('mes', $diff->m);
    }
    
    if ($diff->d > 0) {
        return $diff->d . ' ' . pluralize('día', $diff->d);
    }
    
    if ($diff->h > 0) {
        return $diff->h . ' ' . pluralize('hora', $diff->h);
    }
    
    if ($diff->i > 0) {
        return $diff->i . ' ' . pluralize('minuto', $diff->i);
    }
    
    return 'ahora mismo';
}

/**
 * Formatear tamaño de archivo
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Formatear teléfono colombiano
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    if (strlen($phone) === 10) {
        return '(' . substr($phone, 0, 3) . ') ' . substr($phone, 3, 3) . '-' . substr($phone, 6);
    }
    
    return $phone;
}

/**
 * Capitalizar primera letra de cada palabra
 */
function titleCase($text) {
    return mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');
}

/**
 * Convertir a mayúsculas
 */
function upperCase($text) {
    return mb_strtoupper($text, 'UTF-8');
}

/**
 * Convertir a minúsculas
 */
function lowerCase($text) {
    return mb_strtolower($text, 'UTF-8');
}

/**
 * Formatear porcentaje
 */
function formatPercentage($value, $decimals = 2) {
    return number_format($value, $decimals, ',', '.') . '%';
}

/**
 * Calcular porcentaje de descuento
 */
function calculateDiscount($originalPrice, $discountedPrice) {
    if ($originalPrice <= 0) {
        return 0;
    }
    
    $discount = (($originalPrice - $discountedPrice) / $originalPrice) * 100;
    return round($discount, 0);
}