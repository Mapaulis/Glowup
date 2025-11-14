<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/user/User.php';
require_once __DIR__ . '/../../middleware/GuestMiddleware.php';
require_once __DIR__ . '/../../middleware/ValidationMiddleware.php';

class AuthController extends Controller {
    private $userModel;
    
    public function __construct() {
        parent::__construct();
        $this->userModel = new User();
    }
    
    /**
     * Mostrar formulario de login
     */
    public function showLogin() {
        $middleware = new GuestMiddleware();
        $middleware->handle();
        
        $data = ['title' => 'Iniciar Sesión'];
        $this->render('user.login', $data);
    }
    
    /**
     * Procesar login
     */
    public function login() {
        ValidationMiddleware::validateCsrf();
        
        $email = $this->request->post('email');
        $password = $this->request->post('password');
        $remember = $this->request->post('remember');
        
        // Validar datos
        $errors = ValidationMiddleware::validate(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email', 'password' => 'required']
        );
        
        if (!empty($errors)) {
            $this->session->flash('errors', $errors);
            $this->session->flash('old_email', $email);
            return $this->redirect(url('/login'));
        }
        
        // Verificar intentos de login
        $attemptCheck = checkLoginAttempts($email);
        if (!$attemptCheck['allowed']) {
            $this->session->flash('error', $attemptCheck['message']);
            return $this->redirect(url('/login'));
        }
        
        // Verificar credenciales
        $user = $this->userModel->verifyLogin($email, $password);
        
        if (!$user) {
            registerFailedLogin($email);
            $this->session->flash('error', 'Credenciales incorrectas');
            $this->session->flash('old_email', $email);
            return $this->redirect(url('/login'));
        }
        
        // Login exitoso
        clearLoginAttempts($email);
        
        // Establecer sesión
        $this->session->set('user_id', $user['id']);
        $this->session->set('user_name', $user['name']);
        $this->session->set('user_email', $user['email']);
        $this->session->set('user_role', $user['role']);
        
        // Regenerar ID de sesión por seguridad
        $this->session->regenerate();
        
        // Actualizar último login
        $this->userModel->updateLastLogin($user['id']);
        
        // Transferir carrito de sesión a usuario
        if ($this->session->get('cart_session_id')) {
            require_once __DIR__ . '/../../models/cart/Cart.php';
            $cartModel = new Cart();
            $cartModel->transferToUser($this->session->get('cart_session_id'), $user['id']);
            $this->session->remove('cart_session_id');
        }
        
        // Redirigir a URL intentada o home
        $intendedUrl = $this->session->flash('intended_url') ?? url('/');
        $this->redirect($intendedUrl);
    }
    
    /**
     * Mostrar formulario de registro
     */
    public function showRegister() {
        $middleware = new GuestMiddleware();
        $middleware->handle();
        
        $data = ['title' => 'Registrarse'];
        $this->render('user.register', $data);
    }
    
    /**
     * Procesar registro
     */
    public function register() {
        ValidationMiddleware::validateCsrf();
        
        $name = $this->request->post('name');
        $email = $this->request->post('email');
        $password = $this->request->post('password');
        $passwordConfirmation = $this->request->post('password_confirmation');
        
        // Validar datos
        $errors = ValidationMiddleware::validate([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation
        ], [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed'
        ]);
        
        // Validar contraseña fuerte
        if (!validateStrongPassword($password)) {
            $errors['password'][] = 'La contraseña debe contener al menos una mayúscula, una minúscula y un número';
        }
        
        if (!empty($errors)) {
            $this->session->flash('errors', $errors);
            saveOldInput(['name' => $name, 'email' => $email]);
            return $this->redirect(url('/register'));
        }
        
        // Crear usuario
        $userId = $this->userModel->createUser([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'customer',
            'status' => 'active'
        ]);
        
        if ($userId) {
            // Auto-login
            $user = $this->userModel->find($userId);
            $this->session->set('user_id', $user['id']);
            $this->session->set('user_name', $user['name']);
            $this->session->set('user_email', $user['email']);
            $this->session->set('user_role', $user['role']);
            $this->session->regenerate();
            
            $this->session->flash('success', '¡Registro exitoso! Bienvenido a nuestra tienda');
            $this->redirect(url('/'));
        } else {
            $this->session->flash('error', 'Error al crear la cuenta. Intenta de nuevo');
            $this->redirect(url('/register'));
        }
    }
    
    /**
     * Cerrar sesión
     */
    public function logout() {
        $this->session->clear();
        $this->session->destroy();
        
        $this->redirect(url('/'));
    }
    
    /**
     * Mostrar formulario de recuperación de contraseña
     */
    public function showForgotPassword() {
        $data = ['title' => 'Recuperar Contraseña'];
        $this->render('user.forgot-password', $data);
    }
    
    /**
     * Procesar recuperación de contraseña
     */
    public function forgotPassword() {
        ValidationMiddleware::validateCsrf();
        
        $email = $this->request->post('email');
        
        $user = $this->userModel->findByEmail($email);
        
        if ($user) {
            // Generar token de recuperación
            $token = generateToken();
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $this->userModel->update($user['id'], [
                'reset_token' => $token,
                'reset_token_expiry' => $expiry
            ]);
            
            // TODO: Enviar email con enlace de recuperación
            // sendPasswordResetEmail($email, $token);
            
            $this->session->flash('success', 'Se ha enviado un enlace de recuperación a tu email');
        } else {
            // Por seguridad, no revelar si el email existe
            $this->session->flash('success', 'Si el email existe, recibirás un enlace de recuperación');
        }
        
        $this->redirect(url('/login'));
    }
}