<?php
require_once 'includes/config.php';

// Get post ID from URL
$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check if this is a view request or download request
$viewMode = isset($_GET['view']) && $_GET['view'] === '1';

if (!$postId) {
    setFlashMessage('danger', 'Invalid content ID.');
    redirect('content.php');
}

// Get post data
$post = $db->selectOne(
    "SELECT p.*, t.user_id as teacher_user_id 
     FROM posts p 
     JOIN teachers t ON p.teacher_id = t.id 
     WHERE p.id = :id",
    ['id' => $postId]
);

if (!$post) {
    setFlashMessage('danger', 'Content not found.');
    redirect('content.php');
}

// Check if user is allowed to download
$canDownload = false;

// Check if content is public
if ($post['visibility'] === 'public') {
    $canDownload = true;
} 
// If content is private, check if user is subscribed to the teacher
else if ($auth->isLoggedIn() && $auth->getUserRole() === 'student') {
    $student = $db->selectOne(
        "SELECT * FROM students WHERE user_id = :user_id",
        ['user_id' => $auth->getCurrentUser()['id']]
    );
    
    if ($student) {
        $subscription = $db->selectOne(
            "SELECT * FROM subscriptions WHERE student_id = :student_id AND teacher_id = :teacher_id",
            ['student_id' => $student['id'], 'teacher_id' => $post['teacher_id']]
        );
        
        $canDownload = !empty($subscription);
    }
} 
// Teacher can download their own content
else if ($auth->isLoggedIn() && $auth->getUserRole() === 'teacher') {
    $teacher = $db->selectOne(
        "SELECT * FROM teachers WHERE user_id = :user_id",
        ['user_id' => $auth->getCurrentUser()['id']]
    );
    
    $canDownload = ($teacher && $teacher['id'] === $post['teacher_id']);
}
// Admin can download any content
else if ($auth->isLoggedIn() && $auth->getUserRole() === 'admin') {
    $canDownload = true;
}

if (!$canDownload) {
    setFlashMessage('danger', 'You do not have permission to download this content. Please subscribe to the teacher to access it.');
    redirect('content.php');
}

// File path
$filePath = $_SERVER['DOCUMENT_ROOT'] . UPLOADS_PATH . $post['file_path'];

// Check if file exists
if (!file_exists($filePath)) {
    setFlashMessage('danger', 'File not found. Please contact the administrator.');
    redirect('content.php');
}

// Only increment download counter if this is an actual download (not a view)
if (!$viewMode) {
    // Increment download counter
    $db->query(
        "UPDATE posts SET download_count = download_count + 1 WHERE id = :id",
        ['id' => $postId]
    );
}

// Get file information
$fileInfo = pathinfo($filePath);
$fileName = $fileInfo['basename'];
$extension = strtolower($fileInfo['extension']);

// Set appropriate content type based on file extension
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

// Set appropriate headers
header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($filePath));

// Set content disposition based on mode
if ($viewMode) {
    // For viewing inline
    header('Content-Disposition: inline; filename="' . $fileName . '"');
} else {
    // For downloading
    header('Content-Description: File Transfer');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
}

// Clear output buffer
ob_clean();
flush();

// Read file and output to browser
readfile($filePath);
exit;
?>