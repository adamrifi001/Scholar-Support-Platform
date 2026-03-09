<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include constants
require_once __DIR__ . '/constants.php';

// Include database configuration
require_once __DIR__ . '/config.db.php';

// Include utility functions
require_once __DIR__ . '/functions.php';

// Include database class
require_once __DIR__ . '/db.php';

// Include authentication class
require_once __DIR__ . '/auth.php';

// Create database and auth instances
$db = new Database();
$auth = new Auth($db);