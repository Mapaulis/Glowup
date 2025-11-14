<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/user/User.php';
require_once __DIR__ . '/../../models/user/Address.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

class ProfileController extends Controller {
    private $userModel;
    private $addressModel;
    
    public function __construct() {
        parent::__construct();
        
        // Verificar autenticación
        $middleware = new AuthMiddleware();
        $middleware->handle();
        
        $this->userModel = new User();
        $this->addressModel = new Address();
    }
    
    /**
     * Página de perfil
     */
    public function index() {
        $userId = $this->session->get('user_id');
        $user = $this->userModel->find($userId);
        
        $data = [
            'title' => 'Mi Perfil',
            'user' => $user
        ];
        
        $this->render('user.profile', $data);
    }
    
    /**
     * Actualizar perfil
     */
    public function update() {
        ValidationMiddleware::validateCsrf();
        
        $userId = $this->session->get('user_id');
        $name = $this->request->post('name');
        $phone = $this->request->post('phone');
        
        // Validar
        $errors = ValidationMiddleware::validate([
            'name' => $name,
            'phone' => $phone
        ], [
            'name' => 'required|min:3|max:100',
            'phone' => 'required'
        ]);
        
        if (!empty($errors)) {
            $this->session->flash('errors', $errors);
            return $this->redirect(url('/perfil'));
        }
        
        // Actualizar
        $updated = $this->userModel->update($userId, [
            'name' => $name,
            'phone' => $phone,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($updated) {
            $this->session->set('user_name', $name);
            $this->session->flash('success', 'Perfil actualizado correctamente');
        } else {
            $this->session->flash('error', 'Error al actualizar el perfil');
        }
        
        $this->redirect(url('/perfil'));
    }
    
    /**
     * Mis pedidos
     */
    public function orders() {
        $userId = $this->session->get('user_id');
        $orders = $this->userModel->getOrders($userId);
        
        $data = [
            'title' => 'Mis Pedidos',
            'orders' => $orders
        ];
        
        $this->render('user.orders', $data);
    }
    
    /**
     * Mis direcciones
     */
    public function addresses() {
        $userId = $this->session->get('user_id');
        $addresses = $this->addressModel->getUserAddresses($userId);
        
        $data = [
            'title' => 'Mis Direcciones',
            'addresses' => $addresses
        ];
        
        $this->render('user.addresses', $data);
    }
    
    /**
     * Agregar dirección
     */
    public function addAddress() {
        ValidationMiddleware::validateCsrf();
        
        $userId = $this->session->get('user_id');
        
        $addressData = [
            'user_id' => $userId,
            'full_name' => $this->request->post('full_name'),
            'phone' => $this->request->post('phone'),
            'address' => $this->request->post('address'),
            'city' => $this->request->post('city'),
            'state' => $this->request->post('state'),
            'postal_code' => $this->request->post('postal_code'),
            'is_default' => $this->request->post('is_default', 0)
        ];
        
        $addressId = $this->addressModel->createAddress($addressData);
        
        if ($addressId) {
            $this->session->flash('success', 'Dirección agregada correctamente');
        } else {
            $this->session->flash('error', 'Error al agregar la dirección');
        }
        
        $this->redirect(url('/perfil/direcciones'));
    }
    
    /**
     * Wishlist
     */
    public function wishlist() {
        $userId = $this->session->get('user_id');
        
        // TODO: Implementar modelo Wishlist
        
        $data = [
            'title' => 'Lista de Deseos',
            'wishlistItems' => []
        ];
        
        $this->render('user.wishlist', $data);
    }
}