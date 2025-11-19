<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/user/User.php';
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../middleware/ValidationMiddleware.php';

class AdminUserController extends Controller {
    private $userModel;
    
    public function __construct() {
        parent::__construct();
        
        // Requiere rol de administrador
        $middleware = new AdminMiddleware();
        $middleware->handle();
        
        $this->userModel = new User();
    }
    
    /**
     * Listar usuarios
     */
    public function index() {
        $page = $this->request->get('page', 1);
        $search = $this->request->get('search', '');
        
        $result = $this->userModel->paginate($page, 20);
        
        $data = [
            'title' => 'Gestión de Usuarios - Admin',
            'users' => $result['data'],
            'pagination' => $result
        ];
        
        $this->render('admin.users.index', $data);
    }
    
    /**
     * Ver detalle de usuario
     */
    public function show($id) {
        $user = $this->userModel->find($id);
        
        if (!$user) {
            $this->session->flash('error', 'Usuario no encontrado');
            return $this->redirect(url('/admin/usuarios'));
        }
        
        // Obtener pedidos del usuario
        $orders = $this->userModel->getOrders($id);
        
        // Obtener direcciones
        $addresses = $this->userModel->getAddresses($id);
        
        $data = [
            'title' => 'Usuario: ' . $user['name'] . ' - Admin',
            'user' => $user,
            'orders' => $orders,
            'addresses' => $addresses
        ];
        
        $this->render('admin.users.detail', $data);
    }
    
    /**
     * Actualizar usuario
     */
    public function update($id) {
        ValidationMiddleware::validateCsrf();
        
        $user = $this->userModel->find($id);
        
        if (!$user) {
            $this->session->flash('error', 'Usuario no encontrado');
            return $this->redirect(url('/admin/usuarios'));
        }
        
        $name = $this->request->post('name');
        $email = $this->request->post('email');
        $role = $this->request->post('role');
        $status = $this->request->post('status');
        
        // Validar
        $errors = ValidationMiddleware::validate([
            'name' => $name,
            'email' => $email
        ], [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email'
        ]);
        
        // Verificar si el email ya existe (excluyendo el usuario actual)
        if ($this->userModel->emailExists($email, $id)) {
            $errors['email'][] = 'El email ya está en uso';
        }
        
        if (!empty($errors)) {
            $this->session->flash('errors', $errors);
            return $this->redirect(url('/admin/usuarios/' . $id));
        }
        
        // Actualizar
        $updated = $this->userModel->update($id, [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($updated) {
            $this->session->flash('success', 'Usuario actualizado correctamente');
        } else {
            $this->session->flash('error', 'Error al actualizar el usuario');
        }
        
        $this->redirect(url('/admin/usuarios'));
    }
    
    /**
     * Eliminar usuario
     */
    public function delete($id) {
        ValidationMiddleware::validateCsrf();
        
        $user = $this->userModel->find($id);
        
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Usuario no encontrado'], 404);
        }
        
        // No permitir eliminar administradores
        if ($user['role'] === 'admin') {
            return $this->json(['success' => false, 'message' => 'No se puede eliminar un administrador'], 403);
        }
        
        // Cambiar estado en lugar de eliminar físicamente
        $updated = $this->userModel->update($id, ['status' => 'inactive']);
        
        if ($updated) {
            return $this->json(['success' => true, 'message' => 'Usuario eliminado']);
        }
        
        return $this->json(['success' => false, 'message' => 'Error al eliminar'], 500);
    }
}