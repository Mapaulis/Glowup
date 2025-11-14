<?php

$router = $app->getRouter();

// ==================== RUTAS PÚBLICAS ====================

// Página principal
$router->get('/', 'HomeController@index');

// Autenticación
$router->get('/login', 'user/AuthController@showLogin');
$router->post('/login', 'user/AuthController@login');
$router->get('/register', 'user/AuthController@showRegister');
$router->post('/register', 'user/AuthController@register');
$router->get('/logout', 'user/AuthController@logout');
$router->get('/forgot-password', 'user/AuthController@showForgotPassword');
$router->post('/forgot-password', 'user/AuthController@forgotPassword');

// Productos
$router->get('/productos', 'product/ProductController@index');
$router->get('/productos/{id}', 'product/ProductController@show');
$router->get('/categorias/{id}', 'product/CategoryController@show');
$router->get('/buscar', 'product/SearchController@search');

// Carrito
$router->get('/carrito', 'cart/CartController@index');
$router->post('/carrito/agregar', 'cart/CartController@add');
$router->post('/carrito/actualizar', 'cart/CartController@update');
$router->post('/carrito/eliminar', 'cart/CartController@remove');
$router->post('/carrito/limpiar', 'cart/CartController@clear');

// ==================== RUTAS PROTEGIDAS (USUARIOS) ====================

// Perfil
$router->get('/perfil', 'user/ProfileController@index');
$router->post('/perfil/actualizar', 'user/ProfileController@update');
$router->get('/perfil/pedidos', 'user/ProfileController@orders');
$router->get('/perfil/direcciones', 'user/ProfileController@addresses');
$router->post('/perfil/direcciones/agregar', 'user/ProfileController@addAddress');
$router->get('/perfil/wishlist', 'user/ProfileController@wishlist');

// Checkout
$router->get('/checkout', 'checkout/CheckoutController@index');
$router->post('/checkout/procesar', 'checkout/CheckoutController@process');
$router->get('/checkout/confirmacion/{orderId}', 'checkout/CheckoutController@confirmation');

// Pedidos
$router->get('/pedidos/{id}', 'order/OrderController@show');
$router->get('/pedidos/{id}/rastrear', 'order/OrderController@track');
$router->post('/pedidos/{id}/cancelar', 'order/OrderController@cancel');

// Pagos
$router->post('/pago/procesar', 'payment/PaymentController@process');
$router->get('/pago/exito', 'payment/PaymentController@success');
$router->get('/pago/error', 'payment/PaymentController@error');

// Reseñas
$router->post('/productos/{id}/resena', 'review/ReviewController@store');

// ==================== RUTAS ADMIN ====================

// Dashboard
$router->get('/admin', 'admin/AdminDashboardController@index');
$router->get('/admin/dashboard', 'admin/AdminDashboardController@index');

// Productos Admin
$router->get('/admin/productos', 'admin/AdminProductController@index');
$router->get('/admin/productos/crear', 'admin/AdminProductController@create');
$router->post('/admin/productos/guardar', 'admin/AdminProductController@store');
$router->get('/admin/productos/editar/{id}', 'admin/AdminProductController@edit');
$router->post('/admin/productos/actualizar/{id}', 'admin/AdminProductController@update');
$router->post('/admin/productos/eliminar/{id}', 'admin/AdminProductController@delete');

// Pedidos Admin
$router->get('/admin/pedidos', 'admin/AdminOrderController@index');
$router->get('/admin/pedidos/{id}', 'admin/AdminOrderController@show');
$router->post('/admin/pedidos/{id}/actualizar-estado', 'admin/AdminOrderController@updateStatus');

// Usuarios Admin
$router->get('/admin/usuarios', 'admin/AdminUserController@index');
$router->get('/admin/usuarios/{id}', 'admin/AdminUserController@show');
$router->post('/admin/usuarios/{id}/actualizar', 'admin/AdminUserController@update');
$router->post('/admin/usuarios/{id}/eliminar', 'admin/AdminUserController@delete');

// Inventario Admin
$router->get('/admin/inventario', 'admin/AdminInventoryController@index');
$router->post('/admin/inventario/actualizar', 'admin/AdminInventoryController@update');

// Reportes Admin
$router->get('/admin/reportes/ventas', 'admin/AdminReportController@sales');
$router->get('/admin/reportes/productos', 'admin/AdminReportController@products');
$router->get('/admin/reportes/clientes', 'admin/AdminReportController@customers');

// Página 404
$router->notFound(function() {
    http_response_code(404);
    require APP_PATH . '/views/errors/404.php';
});