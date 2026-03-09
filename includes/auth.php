<?php
class Auth {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            setFlashMessage('danger', 'You must be logged in to access this page.');
            redirect('auth/login.php');
            exit;
        }
    }
    
    public function getUserRole() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return $_SESSION['role'] ?? null;
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $userId = $_SESSION['user_id'];
        return $this->db->selectOne(
            "SELECT * FROM users WHERE id = :id",
            ['id' => $userId]
        );
    }
    
    public function login($username, $password) {
        $user = $this->db->selectOne(
            "SELECT * FROM users WHERE username = :username",
            ['username' => $username]
        );
        
        if (!$user) {
            return false;
        }
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            $this->db->update(
                'users',
                ['updated_at' => date('Y-m-d H:i:s')],
                'id = :id',
                ['id' => $user['id']]
            );
            
            return true;
        }
        
        return false;
    }
    
    public function register($userData) {
        $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
        
        return $this->db->insert('users', $userData);
    }
    
    public function logout() {
        $_SESSION = [];
        
        session_destroy();
        
        return true;
    }
    
    public function requireRole($role) {
        $this->requireLogin();
        
        $userRole = $this->getUserRole();
        if ($userRole !== $role) {
            setFlashMessage('danger', 'You do not have permission to access this page.');
            
            if ($userRole === 'student') {
                redirect('student/dashboard.php');
            } elseif ($userRole === 'teacher') {
                redirect('teacher/dashboard.php');
            } elseif ($userRole === 'admin') {
                redirect('admin/dashboard.php');
            } else {
                redirect('');
            }
            
            exit;
        }
    }
}