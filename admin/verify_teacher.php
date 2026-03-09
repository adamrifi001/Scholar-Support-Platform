<?php
require_once '../includes/config.php';

// Ensure user is logged in and is an admin
$auth->requireRole('admin');

// Function to fix redirect
function safe_redirect($path) {
    // Check if this is already a full URL
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        $url = $path;
    } 
    // Check if it's an absolute path starting with BASE_PATH
    else if (strpos($path, BASE_PATH) === 0) {
        $url = $path;
    }
    // Check if it's an absolute path starting with /
    else if (substr($path, 0, 1) === '/') {
        // Check if BASE_PATH starts with / and also ensure we don't double-slash
        if (substr(BASE_PATH, 0, 1) === '/') {
            $url = substr(BASE_PATH, 1) . ltrim($path, '/');
        } else {
            $url = BASE_PATH . ltrim($path, '/');
        }
    } 
    // Relative path, add BASE_PATH
    else {
        $url = BASE_PATH . $path;
    }
    
    echo "Redirecting to: " . htmlspecialchars($url);
    
    // Actually redirect
    header('Location: ' . $url);
    exit;
}

// Print current BASE_PATH
echo "<p>Current BASE_PATH: " . htmlspecialchars(BASE_PATH) . "</p>";

// Add links to test
echo "<p><a href='javascript:void(0)' onclick='document.getElementById(\"form1\").submit();'>Test redirect to dashboard.php</a></p>";
echo "<form id='form1' method='post'><input type='hidden' name='test' value='dashboard.php'></form>";

echo "<p><a href='javascript:void(0)' onclick='document.getElementById(\"form2\").submit();'>Test redirect to /admin/dashboard.php</a></p>";
echo "<form id='form2' method='post'><input type='hidden' name='test' value='/admin/dashboard.php'></form>";

echo "<p><a href='" . BASE_PATH . "admin/dashboard.php'>Direct link to dashboard</a></p>";

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test'])) {
    safe_redirect($_POST['test']);
}
?>