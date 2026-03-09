<?php
require_once 'includes/config.php';

// Get all verified teachers
$teachers = $db->select(
    "SELECT t.*, u.username, u.profile_image, 
            (SELECT COUNT(*) FROM subscriptions WHERE teacher_id = t.id) as student_count,
            (SELECT COUNT(*) FROM posts WHERE teacher_id = t.id) as post_count
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     WHERE t.verification_status = 'verified'
     ORDER BY t.rating DESC, student_count DESC"
);

// Check if current user is logged in and is a student
$isStudent = false;
$subscribedTeacherIds = [];

if ($auth->isLoggedIn() && $auth->getUserRole() === 'student') {
    $isStudent = true;
    
    // Get current student info
    $student = $db->selectOne(
        "SELECT * FROM students WHERE user_id = :user_id",
        ['user_id' => $auth->getCurrentUser()['id']]
    );
    
    if ($student) {
        // Get subscriptions for the current student
        $subscriptions = $db->select(
            "SELECT teacher_id FROM subscriptions WHERE student_id = :student_id",
            ['student_id' => $student['id']]
        );
        
        $subscribedTeacherIds = array_column($subscriptions, 'teacher_id');
    }
}

$pageTitle = "Find Teachers - " . APP_NAME;
include 'components/header.php';
?>

<div class="teachers-page">
    <div class="container">
        <div class="page-header">
            <h1>Find Teachers</h1>
            <p class="lead">Discover qualified teachers in various subjects</p>
        </div>
        
        <!-- Teachers Grid -->
        <div class="teachers-grid">
            <?php if (!empty($teachers)): ?>
                <?php foreach ($teachers as $teacher): ?>
                    <div class="teacher-card">
                        <div class="teacher-header">
                            <div class="teacher-avatar">
                                <img src="<?= $teacher['profile_image'] ? (UPLOADS_PATH . $teacher['profile_image']) : (IMAGES_PATH . 'default-avatar.png') ?>" alt="<?= htmlspecialchars($teacher['username']) ?>">
                                <?php if ($isStudent && in_array($teacher['id'], $subscribedTeacherIds)): ?>
                                    <div class="subscription-badge">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="teacher-rating">
                                <?= formatStars($teacher['rating']) ?>
                            </div>
                        </div>
                        
                        <div class="teacher-body">
                            <h3 class="teacher-name"><?= htmlspecialchars($teacher['username']) ?></h3>
                            
                            <div class="teacher-subject">
                                <i class="fas fa-book"></i> <?= htmlspecialchars($teacher['subject']) ?>
                            </div>
                            
                            <div class="teacher-stats">
                                <div class="stat">
                                    <i class="fas fa-user-graduate"></i>
                                    <span><?= $teacher['student_count'] ?> Students</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-file-alt"></i>
                                    <span><?= $teacher['post_count'] ?> Materials</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-briefcase"></i>
                                    <span><?= $teacher['experience'] ?> Years Exp.</span>
                                </div>
                            </div>
                            
                            <div class="teacher-bio">
                                <?= nl2br(htmlspecialchars(substr($teacher['bio'] ?? '', 0, 120))) ?><?= (strlen($teacher['bio'] ?? '') > 120 ? '...' : '') ?>
                            </div>
                        </div>
                        
                        <div class="teacher-footer">
                            <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $teacher['id'] ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-user"></i> View Profile
                            </a>
                            
                            <?php if ($isStudent): ?>
                                <?php if (in_array($teacher['id'], $subscribedTeacherIds)): ?>
                                    <a href="<?= BASE_PATH ?>messages.php?user=<?= $teacher['user_id'] ?>" class="btn btn-outline btn-block">
                                        <i class="fas fa-comment"></i> Message
                                    </a>
                                <?php else: ?>
                                    <form method="POST" action="<?= BASE_PATH ?>student/subscribe.php">
                                        <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-block">
                                            <i class="fas fa-user-plus"></i> Subscribe
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif (!$auth->isLoggedIn()): ?>
                                <a href="<?= BASE_PATH ?>auth/login.php" class="btn btn-outline btn-block">
                                    <i class="fas fa-sign-in-alt"></i> Login to Subscribe
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h2>No Teachers Found</h2>
                    <p>We couldn't find any verified teachers at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .teachers-page {
        padding: 2rem 0;
    }
    
    .page-header {
        margin-bottom: 2rem;
        text-align: center;
    }
    
    .page-header h1 {
        margin-bottom: 0.5rem;
    }
    
    .page-header .lead {
        color: #6c757d;
    }
    
    .teachers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .teacher-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .teacher-header {
        padding: 1.5rem;
        background-color: #f8f9fa;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .teacher-avatar {
        position: relative;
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
    
    .subscription-badge {
        position: absolute;
        bottom: 0;
        right: 0;
        background-color: #28a745;
        color: white;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        border: 2px solid white;
    }
    
    .teacher-rating {
        color: #ffc107;
    }
    
    .teacher-body {
        padding: 1.5rem;
        flex-grow: 1;
    }
    
    .teacher-name {
        margin-top: 0;
        margin-bottom: 0.5rem;
    }
    
    .teacher-subject {
        color: #4a6bdf;
        font-weight: 500;
        margin-bottom: 1rem;
    }
    
    .teacher-stats {
        display: flex;
        flex-wrap: wrap;
        margin-bottom: 1rem;
        gap: 0.5rem;
    }
    
    .teacher-stats .stat {
        background-color: #f8f9fa;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.85rem;
        color: #495057;
    }
    
    .teacher-bio {
        color: #6c757d;
        font-size: 0.9rem;
        line-height: 1.5;
    }
    
    .teacher-footer {
        padding: 1.5rem;
        background-color: #f8f9fa;
        border-top: 1px solid #e9ecef;
    }
    
    .btn-block {
        display: block;
        width: 100%;
        text-align: center;
        margin-bottom: 0.5rem;
    }
    
    .btn-block:last-child {
        margin-bottom: 0;
    }
    
    .empty-state {
        grid-column: 1 / -1;
        text-align: center;
        padding: 3rem;
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .empty-state-icon {
        font-size: 3rem;
        color: #6c757d;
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
        .teachers-grid {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        }
    }
</style>

<?php include 'components/footer.php'; ?>