<?php
require_once '../includes/config.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        setFlashMessage('danger', 'Please enter both username and password.');
    } else {
        $success = $auth->login($username, $password);
        
        if ($success) {
            $userRole = $auth->getUserRole();
            
           
            if ($userRole === 'student') {
                redirect('student/dashboard.php');
            } elseif ($userRole === 'teacher') {
                redirect('teacher/dashboard.php');
            } elseif ($userRole === 'admin') {
                redirect('admin/dashboard.php');
            } else {
                redirect('');
            }
        } else {
            setFlashMessage('danger', 'Invalid username or password.');
        }
    }
}

$pageTitle = "Login - Scholar Support";
include '../components/header.php';
?>
<div class="auth-page">
    <div class="container">
        <div class="auth-form-container">
            <h1>Login to Your Account</h1>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-block">Sign In</button>
            </form>
            <div class="auth-links">
                <p>Don't have an account? <a href="<?= BASE_PATH ?>auth/register.php">Register here</a></p>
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
.form-group input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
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