<?php
require_once '../includes/config.php';

// Get teacher ID from URL
$teacherId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$teacherId) {
    setFlashMessage('danger', 'Invalid teacher ID.');
    redirect('../index.php');
}

// Get current user if logged in
$user = $auth->getCurrentUser();
$userRole = $user ? $auth->getUserRole() : '';
$isAdmin = ($userRole === 'admin');

// Get teacher with user info
$teacher = $db->selectOne(
    "SELECT t.*, u.username, u.email, u.created_at,
            (SELECT COUNT(*) FROM subscriptions WHERE teacher_id = t.id) as subscribers,
            (SELECT COUNT(*) FROM posts WHERE teacher_id = t.id) as content_count,
            (SELECT SUM(download_count) FROM posts WHERE teacher_id = t.id) as total_downloads
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     WHERE t.id = :id",
    ['id' => $teacherId]
);

// Check if teacher exists
if (!$teacher) {
    setFlashMessage('danger', 'Teacher not found.');
    redirect('../index.php');
    exit; // Make sure to exit after redirect
}

// Check if the teacher is verified or if current user is admin or the teacher themselves
if ($teacher['verification_status'] !== 'verified' && !$isAdmin && (!$user || $teacher['user_id'] != $user['id'])) {
    setFlashMessage('info', 'This teacher has not been verified yet.');
    redirect('../index.php');
    exit; // Make sure to exit after redirect
}

// Check if current user is a student
$isStudent = false;
$isSubscribed = false;
$student = null;

if ($user && $userRole === 'student') {
    $isStudent = true;
    
    // Get student info
    $student = $db->selectOne(
        "SELECT * FROM students WHERE user_id = :user_id",
        ['user_id' => $user['id']]
    );
    
    if ($student) {
        // Check if student is subscribed to this teacher
        $subscription = $db->selectOne(
            "SELECT * FROM subscriptions 
             WHERE student_id = :student_id AND teacher_id = :teacher_id",
            ['student_id' => $student['id'], 'teacher_id' => $teacherId]
        );
        
        $isSubscribed = (bool)$subscription;
    }
}

// Get teacher's public content
$contentParams = ['teacher_id' => $teacherId];
$contentWhere = 'p.teacher_id = :teacher_id';

// If not admin and not the teacher themselves, only show public content from verified teachers
if (!$isAdmin && (!$user || $teacher['user_id'] != $user['id'])) {
    if ($isSubscribed) {
        // Subscribed students can see all content from this teacher
        $contentWhere .= ' AND t.verification_status = "verified"';
    } else {
        // Others can only see public content from verified teachers
        $contentWhere .= ' AND p.visibility = "public" AND t.verification_status = "verified"';
    }
}

$posts = $db->select(
    "SELECT p.* 
     FROM posts p
     JOIN teachers t ON p.teacher_id = t.id
     WHERE $contentWhere
     ORDER BY p.created_at DESC
     LIMIT 5",
    $contentParams
);

// Get average rating
$rating = $db->selectOne(
    "SELECT AVG(rating) as average, COUNT(*) as count 
     FROM ratings 
     WHERE teacher_id = :id",
    ['id' => $teacherId]
);
$averageRating = $rating ? round(floatval($rating['average'] ?? 0), 1) : 0;
$ratingCount = $rating ? intval($rating['count'] ?? 0) : 0;

$pageTitle = "Teacher Profile - " . ($teacher ? htmlspecialchars($teacher['username']) : 'Unknown');
include '../components/header.php';
?>

<div class="teacher-profile">
    <div class="container">
        <?php if ($teacher): ?>
            <div class="profile-header">
                <div class="profile-info">
                    <div class="avatar">
                        <img src="<?= IMAGES_PATH ?>default-avatar.png" alt="<?= htmlspecialchars($teacher['username']) ?>">
                        <?php if ($teacher['verification_status'] === 'verified'): ?>
                            <span class="verified-badge" title="Verified Teacher">
                                <i class="fas fa-check-circle"></i>
                            </span>
                        <?php elseif ($teacher['verification_status'] === 'pending'): ?>
                            <span class="pending-badge" title="Verification Pending">
                                <i class="fas fa-clock"></i>
                            </span>
                        <?php else: ?>
                            <span class="rejected-badge" title="Verification Rejected">
                                <i class="fas fa-times-circle"></i>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="profile-details">
                        <h1><?= htmlspecialchars($teacher['username']) ?></h1>
                        <p class="subject"><?= htmlspecialchars($teacher['subject']) ?></p>
                        <div class="teacher-meta">
                            <span class="experience">
                                <i class="fas fa-briefcase"></i> <?= $teacher['experience'] ?> years of experience
                            </span>
                            <span class="joined">
                                <i class="fas fa-calendar-alt"></i> Joined <?= formatDate($teacher['created_at']) ?>
                            </span>
                        </div>
                        <div class="rating-container">
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php if ($i <= $averageRating): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif ($i - 0.5 <= $averageRating): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <span class="rating-value"><?= $averageRating ?></span>
                                <span class="rating-count">(<?= $ratingCount ?> ratings)</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="profile-actions">
                    <?php if ($isStudent && !$isSubscribed): ?>
                        <a href="<?= BASE_PATH ?>student/subscribe.php?teacher_id=<?= $teacher['id'] ?>" class="btn btn-primary">
                            <i class="fas fa-graduation-cap"></i> Subscribe
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($user && $user['id'] != $teacher['user_id']): ?>
                        <a href="<?= BASE_PATH ?>messages.php?user_id=<?= $teacher['user_id'] ?>" class="btn btn-outline">
                            <i class="fas fa-envelope"></i> Message
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($isAdmin): ?>
                        <a href="<?= BASE_PATH ?>admin/manage-teachers.php" class="btn btn-outline">
                            <i class="fas fa-cog"></i> Manage Teacher
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="profile-stats">
                <div class="stat-card">
                    <div class="stat-value"><?= $teacher['subscribers'] ?? 0 ?></div>
                    <div class="stat-label">Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $teacher['content_count'] ?? 0 ?></div>
                    <div class="stat-label">Content Items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $teacher['total_downloads'] ?? 0 ?></div>
                    <div class="stat-label">Downloads</div>
                </div>
            </div>
            
            <div class="profile-content">
                <div class="row">
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h2>About</h2>
                            </div>
                            <div class="card-body">
                                <?php if ($teacher['bio']): ?>
                                    <div class="teacher-bio">
                                        <?= nl2br(htmlspecialchars($teacher['bio'])) ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No bio available.</p>
                                <?php endif; ?>
                                
                                <?php if ($teacher['specialization']): ?>
                                    <div class="specialization">
                                        <h3>Specialization</h3>
                                        <p><?= htmlspecialchars($teacher['specialization']) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h2>Recent Content</h2>
                                <a href="<?= BASE_PATH ?>content.php?teacher_id=<?= $teacher['id'] ?>" class="btn btn-sm btn-outline">
                                    View All
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($posts)): ?>
                                    <div class="content-list">
                                        <?php foreach ($posts as $post): ?>
                                            <div class="content-item">
                                                <div class="content-type">
                                                    <?php if ($post['content_type'] === 'pdf'): ?>
                                                        <i class="fas fa-file-pdf"></i>
                                                    <?php elseif ($post['content_type'] === 'video'): ?>
                                                        <i class="fas fa-file-video"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="content-info">
                                                    <h3>
                                                        <a href="<?= BASE_PATH ?>view.php?id=<?= $post['id'] ?>">
                                                            <?= htmlspecialchars($post['title']) ?>
                                                        </a>
                                                    </h3>
                                                    <div class="content-meta">
                                                        <span class="date"><?= formatDate($post['created_at']) ?></span>
                                                        <?php if ($post['visibility'] === 'private'): ?>
                                                            <span class="visibility">
                                                                <i class="fas fa-lock"></i> Subscribers Only
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No content available.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <p>Teacher not found. The requested teacher profile does not exist or has been removed.</p>
                <a href="<?= BASE_PATH ?>index.php" class="btn btn-primary mt-3">
                    <i class="fas fa-home"></i> Return to Home
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .teacher-profile {
        padding: 2rem 0;
    }
    
    .profile-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
    }
    
    .profile-info {
        display: flex;
    }
    
    .avatar {
        position: relative;
        margin-right: 1.5rem;
    }
    
    .avatar img {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid white;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .verified-badge, .pending-badge, .rejected-badge {
        position: absolute;
        bottom: 0;
        right: 0;
        font-size: 1.25rem;
    }
    
    .verified-badge {
        color: #28a745;
    }
    
    .pending-badge {
        color: #ffc107;
    }
    
    .rejected-badge {
        color: #dc3545;
    }
    
    .profile-details h1 {
        margin: 0 0 0.25rem;
        font-size: 1.75rem;
    }
    
    .subject {
        font-size: 1.1rem;
        color: #4a6bdf;
        margin-bottom: 0.5rem;
    }
    
    .teacher-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        color: #6c757d;
        margin-bottom: 0.5rem;
    }
    
    .rating-container {
        margin-top: 0.5rem;
    }
    
    .stars {
        color: #ffc107;
    }
    
    .rating-value {
        font-weight: bold;
        margin-left: 0.5rem;
    }
    
    .rating-count {
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .profile-actions {
        display: flex;
        gap: 0.75rem;
    }
    
    .profile-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background-color: white;
        border-radius: 0.25rem;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: bold;
        color: #4a6bdf;
    }
    
    .stat-label {
        color: #6c757d;
    }
    
    .row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
    }
    
    .teacher-bio {
        line-height: 1.6;
    }
    
    .specialization {
        margin-top: 1.5rem;
    }
    
    .specialization h3 {
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
    }
    
    .content-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .content-item {
        display: flex;
        align-items: center;
        padding-bottom: 1rem;
        border-bottom: 1px solid #eee;
    }
    
    .content-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .content-type {
        font-size: 1.25rem;
        margin-right: 1rem;
    }
    
    .content-type .fa-file-pdf {
        color: #dc3545;
    }
    
    .content-type .fa-file-video {
        color: #28a745;
    }
    
    .content-info h3 {
        font-size: 1rem;
        margin: 0 0 0.25rem;
    }
    
    .content-meta {
        font-size: 0.8rem;
        color: #6c757d;
        display: flex;
        gap: 1rem;
    }
    
    .text-muted {
        color: #6c757d;
    }
    
    @media (max-width: 768px) {
        .profile-header {
            flex-direction: column;
        }
        
        .profile-actions {
            margin-top: 1rem;
            align-self: flex-start;
        }
    }
</style>

<?php include '../components/footer.php'; ?>