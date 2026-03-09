<?php
/**
 * Application Initialization
 * 
 * This file is responsible for setting up the environment, 
 * loading configurations, and initializing the database.
 */

// Include configuration
require_once __DIR__ . '/config.php';

// Set error reporting mode
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if the uploads directory exists, create it if it doesn't
if (!is_dir(UPLOADS_DIR)) {
    mkdir(UPLOADS_DIR, 0755, true);
}

// Check if database tables exist, if not redirect to initialization
$tableExists = false;
try {
    $pdo = $db->getPdo();
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $tableExists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    // Database error - likely doesn't exist
    $tableExists = false;
}

if (!$tableExists) {
    // Redirect to database initialization page
    redirect('includes/init_database.php');
}