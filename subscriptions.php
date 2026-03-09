<?php
require_once 'includes/config.php';

// Check if user is logged in and is a student
if (!$auth->isLoggedIn() || $auth->getUserRole() !== 'student') {
    setFlashMessage('danger', 'You must be logged in as a student to subscribe to teachers.');
    redirect(BASE_PATH . 'auth/login.php');
}

// Validate request method and required parameters
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlashMessage('danger', 'Invalid request method.');
    redirect(BASE_PATH);
}

$studentId = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
$teacherId = isset($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : 0;
$action = isset($_POST['unsubscribe']) ? 'unsubscribe' : 'subscribe';

if (!$studentId || !$teacherId) {
    setFlashMessage('danger', 'Missing required parameters.');
    redirect(BASE_PATH);
}

// Get current user to verify ownership
$user = $auth->getCurrentUser();
$student = $db->selectOne(
    "SELECT * FROM students WHERE id = :id AND user_id = :user_id",
    ['id' => $studentId, 'user_id' => $user['id']]
);

if (!$student) {
    setFlashMessage('danger', 'You do not have permission to perform this action.');
    redirect(BASE_PATH);
}

// Verify teacher exists and is verified
$teacher = $db->selectOne(
    "SELECT t.*, u.username FROM teachers t JOIN users u ON t.user_id = u.id 
     WHERE t.id = :id AND t.verification_status = 'verified'",
    ['id' => $teacherId]
);

if (!$teacher) {
    setFlashMessage('danger', 'The teacher you are trying to subscribe to does not exist or is not verified.');
    redirect(BASE_PATH);
}

// Check if already subscribed
$subscription = $db->selectOne(
    "SELECT * FROM subscriptions WHERE student_id = :student_id AND teacher_id = :teacher_id",
    ['student_id' => $studentId, 'teacher_id' => $teacherId]
);

// Process the action
$redirectTo = isset($_POST['redirect']) ? $_POST['redirect'] : BASE_PATH . 'teacher/profile.php?id=' . $teacherId;

if ($action === 'subscribe') {
    if ($subscription) {
        setFlashMessage('info', 'You are already subscribed to ' . htmlspecialchars($teacher['username']) . '.');
    } else {
        // Create a new subscription
        $db->insert('subscriptions', [
            'student_id' => $studentId,
            'teacher_id' => $teacherId,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        setFlashMessage('success', 'You have successfully subscribed to ' . htmlspecialchars($teacher['username']) . '.');
        
        // Create a notification for the teacher
        $db->insert('notifications', [
            'user_id' => $teacher['user_id'],
            'type' => 'new_subscription',
            'message' => $user['username'] . ' has subscribed to your profile.',
            'related_id' => $studentId,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
} else {
    if (!$subscription) {
        setFlashMessage('info', 'You are not subscribed to ' . htmlspecialchars($teacher['username']) . '.');
    } else {
        // Delete the subscription
        $db->delete(
            'subscriptions',
            'id = :id',
            ['id' => $subscription['id']]
        );
        
        setFlashMessage('success', 'You have successfully unsubscribed from ' . htmlspecialchars($teacher['username']) . '.');
    }
}

redirect($redirectTo);