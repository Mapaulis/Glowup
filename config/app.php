<?php

return [
    'name' => 'Tienda Online',
    'url' => $_ENV['APP_URL'] ?? 'http://localhost/tienda-online',
    'timezone' => 'America/Bogota',
    'locale' => 'es',
    'debug' => $_ENV['APP_DEBUG'] ?? true,
    
    // Rutas del sistema
    'paths' => [
        'root' => dirname(__DIR__),
        'app' => dirname(__DIR__) . '/app',
        'public' => dirname(__DIR__) . '/public',
        'storage' => dirname(__DIR__) . '/storage',
        'views' => dirname(__DIR__) . '/app/views',
    ],
    
    // Seguridad
    'security' => [
        'password_min_length' => 8,
        'session_lifetime' => 7200, // 2 horas
        'csrf_token_name' => '_token',
    ],
];