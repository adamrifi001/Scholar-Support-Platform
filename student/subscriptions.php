<?php
require_once '../includes/config.php';

// Check if user is logged in and is a student
if (!$auth->isLoggedIn() || $auth->getUserRole() !== 'student') {
    setFlashMessage('danger', 'You must be logged in as a student to view this page.');
    redirect(BASE_PATH . 'auth/login.php');
}

// Get the current user and student info
$user = $auth->getCurrentUser();
$student = $db->selectOne(
    "SELECT * FROM students WHERE user_id = :user_id",
    ['user_id' => $user['id']]
);

if (!$student) {
    setFlashMessage('danger', 'Student profile not found.');
    redirect(BASE_PATH);
}

// Get student's subscriptions with teacher information
$subscriptions = $db->select(
    "SELECT s.*, t.subject, t.rating, t.experience, t.bio, t.specialization,
            u.username as teacher_name, u.profile_image,
            (SELECT COUNT(*) FROM posts WHERE teacher_id = t.id) as post_count
     FROM subscriptions s
     JOIN teachers t ON s.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE s.student_id = :student_id
     ORDER BY s.created_at DESC",
    ['student_id' => $student['id']]
);

// Handle unsubscribe action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unsubscribe'])) {
    $subscriptionId = (int)$_POST['subscription_id'];
    
    $subscription = $db->selectOne(
        "SELECT s.*, u.username as teacher_name 
         FROM subscriptions s
         JOIN teachers t ON s.teacher_id = t.id
         JOIN users u ON t.user_id = u.id
         WHERE s.id = :id AND s.student_id = :student_id",
        ['id' => $subscriptionId, 'student_id' => $student['id']]
    );
    
    if ($subscription) {
        $db->delete(
            'subscriptions',
            'id = :id',
            ['id' => $subscriptionId]
        );
        
        setFlashMessage('success', 'You have successfully unsubscribed from ' . htmlspecialchars($subscription['teacher_name']) . '.');
        redirect(BASE_PATH . 'student/subscriptions.php');
    }
}

$pageTitle = "My Subscriptions - Scholar Support";
include '../components/header.php';
?>

<div class="subscriptions-page">
    <div class="container">
        <div class="page-header">
            <h1>My Subscriptions</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>student/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Find More Teachers
                </a>
            </div>
        </div>
        
        <?php if (!empty($subscriptions)): ?>
            <div class="subscriptions-grid">
                <?php foreach ($subscriptions as $subscription): ?>
                    <div class="subscription-card">
                        <div class="subscription-header">
                            <div class="teacher-avatar">
                                <img src="<?= $subscription['profile_image'] ? (UPLOADS_PATH . $subscription['profile_image']) : (IMAGES_PATH . 'default-avatar.png') ?>" alt="<?= htmlspecialchars($subscription['teacher_name']) ?>">
                            </div>
                            <div class="teacher-rating">
                                <?= formatStars($subscription['rating']) ?>
                            </div>
                        </div>
                        
                        <div class="subscription-body">
                            <h3 class="teacher-name"><?= htmlspecialchars($subscription['teacher_name']) ?></h3>
                            
                            <div class="teacher-subject">
                                <i class="fas fa-book"></i> <?= htmlspecialchars($subscription['subject']) ?>
                            </div>
                            
                            <div class="teacher-stats">
                                <div class="stat">
                                    <i class="fas fa-file-alt"></i>
                                    <span><?= $subscription['post_count'] ?> Materials</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-briefcase"></i>
                                    <span><?= $subscription['experience'] ?> Years Experience</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>Subscribed <?= formatDate($subscription['created_at']) ?></span>
                                </div>
                            </div>
                            
                            <?php if ($subscription['specialization']): ?>
                                <div class="teacher-specialization">
                                    <strong>Specialization:</strong> <?= htmlspecialchars($subscription['specialization']) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="teacher-bio">
                                <?= nl2br(htmlspecialchars(substr($subscription['bio'], 0, 120))) ?><?= (strlen($subscription['bio']) > 120 ? '...' : '') ?>
                            </div>
                        </div>
                        
                        <div class="subscription-footer">
                            <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $subscription['teacher_id'] ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-user"></i> View Profile
                            </a>
                            
                            <a href="<?= BASE_PATH ?>student/teacher-content.php?id=<?= $subscription['teacher_id'] ?>" class="btn btn-outline btn-block">
                                <i class="fas fa-book-reader"></i> View Content
                            </a>
                            
                            <a href="<?= BASE_PATH ?>messages.php?user=<?= $subscription['user_id'] ?>" class="btn btn-outline btn-block">
                                <i class="fas fa-comment"></i> Message
                            </a>
                            
                            <form method="POST" action="" onsubmit="return confirm('Are you sure you want to unsubscribe from this teacher?');">
                                <input type="hidden" name="subscription_id" value="<?= $subscription['id'] ?>">
                                <button type="submit" name="unsubscribe" class="btn btn-danger btn-block">
                                    <i class="fas fa-user-minus"></i> Unsubscribe
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h2>No Subscriptions Yet</h2>
                <p>You haven't subscribed to any teachers yet. Find teachers to get access to their educational content.</p>
                <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Find Teachers
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .subscriptions-page {
        padding: 2rem 0;
    }
    
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .page-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .subscriptions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .subscription-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .subscription-header {
        padding: 1.5rem;
        background-color: #f8f9fa;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .teacher-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid white;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .teacher-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .teacher-rating {
        font-size: 1.25rem;
        color: #ffc107;
    }
    
    .subscription-body {
        padding: 1.5rem;
        flex-grow: 1;
    }
    
    .teacher-name {
        margin: 0 0 0.75rem;
        font-size: 1.25rem;
    }
    
    .teacher-subject {
        margin-bottom: 1rem;
        font-weight: 500;
        color: #4a6bdf;
    }
    
    .teacher-subject i {
        margin-right: 0.5rem;
    }
    
    .teacher-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    
    .stat {
        display: flex;
        align-items: center;
        font-size: 0.9rem;
        color: #6c757d;
    }
    
    .stat i {
        margin-right: 0.5rem;
    }
    
    .teacher-specialization {
        margin-bottom: 1rem;
        font-size: 0.9rem;
    }
    
    .teacher-bio {
        color: #6c757d;
        font-size: 0.9rem;
        line-height: 1.5;
    }
    
    .subscription-footer {
        padding: 1.5rem;
        border-top: 1px solid #eee;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .btn-block {
        display: block;
        width: 100%;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .empty-state-icon {
        font-size: 3rem;
        color: #dee2e6;
        margin-bottom: 1rem;
    }
    
    .empty-state h2 {
        margin-bottom: 0.5rem;
    }
    
    .empty-state p {
        color: #6c757d;
        margin-bottom: 1.5rem;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .page-actions {
            flex-wrap: wrap;
        }
    }
</style>

<?php include '../components/footer.php'; ?>