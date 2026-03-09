<?php
/**
 * Database Initialization Script
 * 
 * Creates database tables if they don't exist.
 * Run this file once to initialize your database.
 */
require_once 'config.php';

// SQL to create tables
$sql = [
    // Users table
    "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `email` VARCHAR(100) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('student', 'teacher', 'admin') NOT NULL DEFAULT 'student',
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        `profile_image` VARCHAR(255) DEFAULT NULL,
        `last_login` DATETIME DEFAULT NULL
    )",
    
    // Students table
    "CREATE TABLE IF NOT EXISTS `students` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT UNSIGNED NOT NULL,
        `scholar_level` ENUM('elementary', 'middle', 'high', 'university') NOT NULL,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )",
    
    // Teachers table
    "CREATE TABLE IF NOT EXISTS `teachers` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT UNSIGNED NOT NULL,
        `subject` VARCHAR(100) NOT NULL,
        `experience` INT UNSIGNED NOT NULL DEFAULT 0,
        `verification_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
        `rating` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
        `bio` TEXT,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )",
    
    // Posts (Educational Content) table
    "CREATE TABLE IF NOT EXISTS `posts` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `teacher_id` INT UNSIGNED NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `description` TEXT,
        `content_type` ENUM('pdf', 'video') NOT NULL,
        `file_path` VARCHAR(255) NOT NULL,
        `file_size` INT UNSIGNED NOT NULL,
        `visibility` ENUM('public', 'private') NOT NULL DEFAULT 'public',
        `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE
    )",
    
    // Subscriptions table
    "CREATE TABLE IF NOT EXISTS `subscriptions` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `student_id` INT UNSIGNED NOT NULL,
        `teacher_id` INT UNSIGNED NOT NULL,
        `created_at` DATETIME NOT NULL,
        UNIQUE KEY `student_teacher` (`student_id`, `teacher_id`),
        FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE
    )",
    
    // Messages table
    "CREATE TABLE IF NOT EXISTS `messages` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `sender_id` INT UNSIGNED NOT NULL,
        `receiver_id` INT UNSIGNED NOT NULL,
        `content` TEXT NOT NULL,
        `is_read` BOOLEAN NOT NULL DEFAULT 0,
        `sent_at` DATETIME NOT NULL,
        FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )",
    
    // Comments table
    "CREATE TABLE IF NOT EXISTS `comments` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `post_id` INT UNSIGNED NOT NULL,
        `user_id` INT UNSIGNED NOT NULL,
        `content` TEXT NOT NULL,
        `created_at` DATETIME NOT NULL,
        FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )",
    
    // Ratings table
    "CREATE TABLE IF NOT EXISTS `ratings` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `teacher_id` INT UNSIGNED NOT NULL,
        `student_id` INT UNSIGNED NOT NULL,
        `rating` INT UNSIGNED NOT NULL,
        `review` TEXT,
        `created_at` DATETIME NOT NULL,
        UNIQUE KEY `student_teacher` (`student_id`, `teacher_id`),
        FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
    )",
    
    // Notifications table
    "CREATE TABLE IF NOT EXISTS `notifications` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT UNSIGNED NOT NULL,
        `type` VARCHAR(50) NOT NULL,
        `content` TEXT NOT NULL,
        `is_read` BOOLEAN NOT NULL DEFAULT 0,
        `related_id` INT UNSIGNED,
        `created_at` DATETIME NOT NULL,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )",
    
    // Student Progress table
    "CREATE TABLE IF NOT EXISTS `student_progress` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `student_id` INT UNSIGNED NOT NULL,
        `post_id` INT UNSIGNED NOT NULL,
        `progress` ENUM('not_started', 'in_progress', 'completed') NOT NULL DEFAULT 'not_started',
        `last_accessed` DATETIME,
        UNIQUE KEY `student_post` (`student_id`, `post_id`),
        FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
    )"
];

// Execute SQL statements
try {
    foreach ($sql as $query) {
        $db->query($query);
    }
    echo "Database initialized successfully!";
    
    // Check if admin user exists
    $adminCheck = $db->selectOne("SELECT id FROM users WHERE role = 'admin'");
    
    // Create default admin user if none exists
    if (!$adminCheck) {
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $adminUser = [
            'username' => 'admin',
            'email' => 'admin@scholarsupport.com',
            'password' => $adminPassword,
            'role' => 'admin',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('users', $adminUser);
        echo "<br>Default admin user created. Username: admin, Password: admin123";
    }
} catch (PDOException $e) {
    die("Database initialization failed: " . $e->getMessage());
}