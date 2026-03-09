<?php
require_once 'includes/config.php';

// Get file parameter
$filePath = isset($_GET['file']) ? $_GET['file'] : '';

// Security check - prevent directory traversal
if (empty($filePath) || strpos($filePath, '..') !== false) {
    header('HTTP/1.1 400 Bad Request');
    echo 'Invalid request';
    exit;
}

// Get current user if logged in
$user = $auth->getCurrentUser();
$userRole = $user ? $auth->getUserRole() : '';
$isAdmin = ($userRole === 'admin');

// Full file path on the server
$fullPath = UPLOADS_DIR . $filePath;

// Check if file exists
if (!file_exists($fullPath)) {
    header('HTTP/1.1 404 Not Found');
    echo 'File not found';
    exit;
}

// Check if file is associated with a post
$params = ['file_path' => $filePath];

// Security check - verify file is associated with a post
$post = $db->selectOne(
    "SELECT p.*, t.user_id as teacher_user_id, t.verification_status 
     FROM posts p
     JOIN teachers t ON p.teacher_id = t.id
     WHERE p.file_path = :file_path",
    $params
);

if (!$post) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Unauthorized access';
    exit;
}

// Check access permissions
$canAccess = false;

if ($isAdmin) {
    // Admins can view any file
    $canAccess = true;
} elseif ($user && $userRole === 'teacher' && $post['teacher_user_id'] == $user['id']) {
    // Teachers can view their own content
    $canAccess = true;
} elseif ($post['verification_status'] === 'verified') {
    if ($post['visibility'] === 'public') {
        // Public content from verified teachers can be viewed by anyone
        $canAccess = true;
    } elseif ($user && $userRole === 'student') {
        // Student needs to be subscribed to view private content
        $student = $db->selectOne(
            "SELECT * FROM students WHERE user_id = :user_id",
            ['user_id' => $user['id']]
        );
        
        if ($student) {
            // Check if student is subscribed to this teacher
            $subscription = $db->selectOne(
                "SELECT * FROM subscriptions 
                 WHERE student_id = :student_id AND teacher_id = :teacher_id",
                ['student_id' => $student['id'], 'teacher_id' => $post['teacher_id']]
            );
            
            if ($subscription) {
                $canAccess = true;
            }
        }
    }
}

// If can't access, show error
if (!$canAccess) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Unauthorized access';
    exit;
}

// Get file information
$fileInfo = pathinfo($fullPath);
$extension = strtolower($fileInfo['extension']);

// Set appropriate content type
$contentType = 'application/octet-stream'; // Default

// Map common extensions to MIME types
$mimeTypes = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'mp4' => 'video/mp4',
    'webm' => 'video/webm',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif'
];

if (isset($mimeTypes[$extension])) {
    $contentType = $mimeTypes[$extension];
}

// Check if download parameter is set
$isDownload = isset($_GET['download']) && $_GET['download'] === '1';

// Set headers to properly serve the file
header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($fullPath));

// Set content disposition - inline for viewing, attachment for downloading
if ($isDownload) {
    // Force download
    header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
    
    // Update download count
    if ($post) {
        $db->query(
            "UPDATE posts SET download_count = download_count + 1 WHERE id = :id",
            ['id' => $post['id']]
        );
    }
} else {
    // View inline (especially for PDFs and videos)
    header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
}

header('Cache-Control: public, max-age=86400');

// Send file contents
readfile($fullPath);
exit;
?>