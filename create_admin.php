<?php
require_once 'includes/config.php';

// Only allow this script to run locally
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    die('This script can only be run locally for security reasons.');
}

// Admin credentials - you can change these
$username = 'dmin';
$email = 'dmin@example.com';
$password = 'Admin123';

// Let's see what hashing method is used by examining the Auth class or database
echo "<h2>Creating Admin User</h2>";

// Check if a user with this username already exists
$existingUser = $db->selectOne("SELECT * FROM users WHERE username = ?", [$username]);
if ($existingUser) {
    echo "<p>User with username '$username' already exists!</p>";
    exit;
}

// Hash password according to your system's method
// Most systems use password_hash with PASSWORD_DEFAULT
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert the admin user into the database
$result = $db->query(
    "INSERT INTO users (username, email, password, role, created_at, updated_at) 
     VALUES (?, ?, ?, 'admin', NOW(), NOW())",
    [$username, $email, $hashedPassword]
);

if ($result) {
    echo "<p>Admin user created successfully!</p>";
    echo "<p>Username: $username</p>";
    echo "<p>Password: $password</p>";
    echo "<p>Email: $email</p>";
    echo "<p>For security reasons, delete this file after use.</p>";
} else {
    echo "<p>Failed to create admin user. Check your database connection.</p>";
}
?>