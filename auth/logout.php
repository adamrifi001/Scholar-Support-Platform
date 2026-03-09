<?php
require_once '../includes/config.php';


$auth->logout();


setFlashMessage('success', 'You have been successfully logged out.');
redirect('auth/login.php');
?>