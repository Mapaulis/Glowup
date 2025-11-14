<?php

return [
    'gateway' => $_ENV['PAYMENT_GATEWAY'] ?? 'stripe',
    
    'stripe' => [
        'public_key' => $_ENV['STRIPE_PUBLIC_KEY'] ?? '',
        'secret_key' => $_ENV['STRIPE_SECRET_KEY'] ?? '',
    ],
    
    'paypal' => [
        'client_id' => $_ENV['PAYPAL_CLIENT_ID'] ?? '',
        'secret' => $_ENV['PAYPAL_SECRET'] ?? '',
        'mode' => $_ENV['PAYPAL_MODE'] ?? 'sandbox', // sandbox o live
    ],
    
    'currency' => 'COP',
    'tax_rate' => 0.19, // IVA 19%
];