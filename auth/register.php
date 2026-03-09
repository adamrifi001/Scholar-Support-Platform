<?php
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be between 3 and 50 characters.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (!in_array($role, ['student', 'teacher'])) {
        $errors[] = 'Invalid user role.';
    }
    
    $existingUser = $db->selectOne(
        "SELECT * FROM users WHERE username = :username OR email = :email", 
        ['username' => $username, 'email' => $email]
    );
    
    if ($existingUser) {
        if ($existingUser['username'] === $username) {
            $errors[] = 'Username is already taken.';
        }
        if ($existingUser['email'] === $email) {
            $errors[] = 'Email is already registered.';
        }
    }
    
    if (empty($errors)) {
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => $password, 
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $userId = $auth->register($userData);
        
        if ($userId) {
            if ($role === 'student') {
                $studentData = [
                    'user_id' => $userId,
                    'scholar_level' => $_POST['scholar_level'] ?? 'university'
                ];
                
                $db->insert('students', $studentData);
            } elseif ($role === 'teacher') {
                $teacherData = [
                    'user_id' => $userId,
                    'subject' => $_POST['subject'] ?? 'General',
                    'experience' => (int)($_POST['experience'] ?? 0),
                    'verification_status' => 'pending'
                ];
                
                $db->insert('teachers', $teacherData);
            }
            
            $auth->login($username, $password);
            
            setFlashMessage('success', 'Your account has been created successfully!');
            
            if ($role === 'student') {
                redirect('student/dashboard.php');
            } elseif ($role === 'teacher') {
                redirect('teacher/dashboard.php');
            } else {
                redirect('');
            }
        } else {
            setFlashMessage('danger', 'Error creating account. Please try again.');
        }
    } else {
        setFlashMessage('danger', implode('<br>', $errors));
    }
}

$pageTitle = "Register - Scholar Support";
include '../components/header.php';
?>

<div class="auth-page">
    <div class="container">
        <div class="auth-form-container">
            <h1>Create an Account</h1>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <div class="role-selection">
                        <label class="role-option">
                            <input type="radio" name="role" value="student" checked>
                            <div class="role-card">
                                <i class="fas fa-user-graduate"></i>
                                <span>Student</span>
                            </div>
                        </label>
                        <label class="role-option">
                            <input type="radio" name="role" value="teacher">
                            <div class="role-card">
                                <i class="fas fa-chalkboard-teacher"></i>
                                <span>Teacher</span>
                            </div>
                        </label>
                    </div>
                </div>
                <button type="submit" name="register" class="btn btn-primary btn-block">Create Account</button>
            </form>
            <div class="auth-links">
                <p>Already have an account? <a href="<?= BASE_PATH ?>auth/login.php">Sign in</a></p>
            </div>
        </div>
    </div>
</div>

<style>
.auth-page {
    padding: 3rem 0;
    min-height: calc(100vh - 200px);
}
.auth-form-container {
    max-width: 450px;
    margin: 0 auto;
    background-color: white;
    border-radius: 0.25rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    padding: 2rem;
}
.auth-form-container h1 {
    margin-bottom: 1.5rem;
    font-size: 1.75rem;
    text-align: center;
}
.form-group {
    margin-bottom: 1rem;
}
.form-group label {
    display: block;
    margin-bottom: 0.5rem;
}
.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="password"] {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
}
.role-selection {
    display: flex;
    gap: 1rem;
    margin-top: 0.5rem;
}
.role-option {
    flex: 1;
    cursor: pointer;
}
.role-option input {
    display: none;
}
.role-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 1rem;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    transition: all 0.2s;
}
.role-card i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
    color: #6c757d;
}
.role-option input:checked + .role-card {
    border-color: #4a6bdf;
    background-color: #f0f4ff;
}
.role-option input:checked + .role-card i {
    color: #4a6bdf;
}
.btn-block {
    display: block;
    width: 100%;
    margin-top: 1.5rem;
}
.auth-links {
    margin-top: 1.5rem;
    text-align: center;
}
</style>

<?php include '../components/footer.php'; ?>