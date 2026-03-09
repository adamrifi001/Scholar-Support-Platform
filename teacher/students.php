<?php
require_once '../includes/config.php';

// Ensure user is logged in and is a teacher
$auth->requireLogin();
if ($auth->getUserRole() !== 'teacher') {  // Changed from hasRole to getUserRole
    setFlashMessage('danger', 'Access denied. Teacher privileges required.');
    redirect(BASE_PATH . 'index.php');
}

// Get teacher info
$user = $auth->getCurrentUser();
$teacher = $db->selectOne(
    "SELECT * FROM teachers WHERE user_id = ?",
    [$user['id']]
);

if (!$teacher) {
    setFlashMessage('danger', 'Teacher profile not found.');
    redirect(BASE_PATH . 'index.php');
}

// Get subscribed students
$students = $db->select(
    "SELECT s.*, u.username, u.email, u.profile_image,
            sub.created_at as subscription_date
     FROM subscriptions sub
     JOIN students s ON sub.student_id = s.id
     JOIN users u ON s.user_id = u.id
     WHERE sub.teacher_id = ?
     ORDER BY sub.created_at DESC",
    [$teacher['id']]
);

$pageTitle = "My Students - " . APP_NAME;
include '../components/header.php';
?>

<!-- Rest of the HTML remains the same as my previous message -->

<div class="students-page">
    <div class="container">
        <div class="page-header">
            <h1>My Students</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>teacher/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
        
        <div class="students-list">
            <?php if (empty($students)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <p>You don't have any subscribed students yet.</p>
                    <p>When students subscribe to your content, they will appear here.</p>
                </div>
            <?php else: ?>
                <div class="students-grid">
                    <?php foreach ($students as $student): ?>
                        <div class="student-card">
                            <div class="student-header">
                                <?php if (!empty($student['profile_image'])): ?>
                                    <img src="<?= UPLOADS_PATH ?>profiles/<?= $student['profile_image'] ?>" alt="<?= htmlspecialchars($student['username']) ?>" class="student-avatar">
                                <?php else: ?>
                                    <div class="student-initial"><?= strtoupper(substr($student['username'], 0, 1)) ?></div>
                                <?php endif; ?>
                                
                                <div class="student-info">
                                    <h3><?= htmlspecialchars($student['username']) ?></h3>
                                    <p class="scholar-level"><?= ucfirst($student['scholar_level']) ?> Student</p>
                                    <p class="subscription-date">Subscribed: <?= formatDate($student['subscription_date']) ?></p>
                                </div>
                            </div>
                            
                            <div class="student-actions">
                                <a href="<?= BASE_PATH ?>messages.php?user_id=<?= $student['user_id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-comment"></i> Message
                                </a>
                                
                                <a href="<?= BASE_PATH ?>student/profile.php?id=<?= $student['id'] ?>" class="btn btn-sm btn-outline">
                                    <i class="fas fa-user"></i> View Profile
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .students-page {
        padding: 2rem 0;
    }
    
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .page-actions {
        display: flex;
        gap: 1rem;
    }
    
    .students-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
    }
    
    .student-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        padding: 1.5rem;
    }
    
    .student-header {
        display: flex;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    
    .student-avatar {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 1rem;
    }
    
    .student-initial {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background-color: #4a6bdf;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: bold;
        margin-right: 1rem;
    }
    
    .student-info h3 {
        margin: 0 0 0.25rem;
    }
    
    .scholar-level {
        color: #4a6bdf;
        font-weight: bold;
        margin: 0 0 0.25rem;
    }
    
    .subscription-date {
        color: #6c757d;
        font-size: 0.875rem;
        margin: 0;
    }
    
    .student-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .empty-state {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        padding: 3rem;
        text-align: center;
        color: #6c757d;
    }
    
    .empty-state-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #dee2e6;
    }
    
    @media (max-width: 768px) {
        .students-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include '../components/footer.php'; ?>