<?php
require_once '../includes/config.php';

// Ensure user is logged in and is a student
$auth->requireRole('student');

// Get current user
$user = $auth->getCurrentUser();

// Get the student info
$student = $db->selectOne(
    "SELECT * FROM students WHERE user_id = :user_id",
    ['user_id' => $user['id']]
);

if (!$student) {
    setFlashMessage('danger', 'Student profile not found.');
    redirect('index.php');
}

// Get subscribed teachers count
$subscriptionsCount = $db->selectOne(
    "SELECT COUNT(*) as count FROM subscriptions WHERE student_id = :student_id",
    ['student_id' => $student['id']]
);

// Get recent posts from subscribed teachers
$recentPosts = $db->select(
    "SELECT p.*, t.subject, u.username as teacher_name
     FROM posts p
     JOIN teachers t ON p.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     JOIN subscriptions s ON t.id = s.teacher_id
     WHERE s.student_id = :student_id
     ORDER BY p.created_at DESC
     LIMIT 5",
    ['student_id' => $student['id']]
);

// Get recent progress
$recentProgress = $db->select(
    "SELECT sp.*, p.title, p.content_type, u.username as teacher_name
     FROM student_progress sp
     JOIN posts p ON sp.post_id = p.id
     JOIN teachers t ON p.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE sp.student_id = :student_id
     ORDER BY sp.last_accessed DESC
     LIMIT 5",
    ['student_id' => $student['id']]
);

// Get unread messages count
$unreadMessages = $db->selectOne(
    "SELECT COUNT(*) as count FROM messages 
     WHERE receiver_id = :user_id AND is_read = 0",
    ['user_id' => $user['id']]
);

$pageTitle = "Student Dashboard - Scholar Support";
include '../components/header.php';
?>

<div class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <h1>Student Dashboard</h1>
            <div class="dashboard-actions">
                <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Find Teachers
                </a>
                <a href="<?= BASE_PATH ?>student/subscriptions.php" class="btn btn-outline">
                    <i class="fas fa-bookmark"></i> My Subscriptions
                </a>
            </div>
        </div>
        
        <!-- Dashboard Stats -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $subscriptionsCount['count'] ?? 0 ?></h3>
                    <p>Subscribed Teachers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #28a745;">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3><?= count($recentPosts) ?></h3>
                    <p>Recent Content</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #17a2b8;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3><?= count($recentProgress) ?></h3>
                    <p>In Progress</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #ffc107;">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $unreadMessages['count'] ?? 0 ?></h3>
                    <p>Unread Messages</p>
                </div>
            </div>
        </div>
        
        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <div class="row">
                <!-- Recent Content -->
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h2>Recent Content from Your Teachers</h2>
                            <a href="<?= BASE_PATH ?>student/content.php" class="view-all">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentPosts)): ?>
                                <div class="list-group">
                                    <?php foreach ($recentPosts as $post): ?>
                                        <a href="<?= BASE_PATH ?>content.php?id=<?= $post['id'] ?>" class="list-group-item">
                                            <div class="list-item-content">
                                                <div class="content-type-icon">
                                                    <?php if ($post['content_type'] === 'pdf'): ?>
                                                        <i class="fas fa-file-pdf"></i>
                                                    <?php elseif ($post['content_type'] === 'video'): ?>
                                                        <i class="fas fa-file-video"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="content-details">
                                                    <h4><?= htmlspecialchars($post['title']) ?></h4>
                                                    <p>
                                                        <span class="subject"><?= htmlspecialchars($post['subject']) ?></span> | 
                                                        <span class="teacher">By <?= htmlspecialchars($post['teacher_name']) ?></span> | 
                                                        <span class="date"><?= formatDate($post['created_at']) ?></span>
                                                    </p>
                                                </div>
                                                <div class="content-actions">
                                                    <span class="btn btn-sm btn-outline">
                                                        <i class="fas fa-arrow-right"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <p>You don't have any content yet. Try subscribing to some teachers!</p>
                                    <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-primary">
                                        Find Teachers
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Learning Progress -->
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h2>Your Learning Progress</h2>
                            <a href="<?= BASE_PATH ?>student/progress.php" class="view-all">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentProgress)): ?>
                                <div class="list-group">
                                    <?php foreach ($recentProgress as $progress): ?>
                                        <a href="<?= BASE_PATH ?>content.php?id=<?= $progress['post_id'] ?>" class="list-group-item">
                                            <div class="list-item-content">
                                                <div class="content-type-icon">
                                                    <?php if ($progress['content_type'] === 'pdf'): ?>
                                                        <i class="fas fa-file-pdf"></i>
                                                    <?php elseif ($progress['content_type'] === 'video'): ?>
                                                        <i class="fas fa-file-video"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="content-details">
                                                    <h4><?= htmlspecialchars($progress['title']) ?></h4>
                                                    <p>
                                                        <span class="teacher">By <?= htmlspecialchars($progress['teacher_name']) ?></span> | 
                                                        <span class="status">
                                                            <?php if ($progress['progress'] === 'not_started'): ?>
                                                                <i class="fas fa-circle not-started"></i> Not Started
                                                            <?php elseif ($progress['progress'] === 'in_progress'): ?>
                                                                <i class="fas fa-circle in-progress"></i> In Progress
                                                            <?php else: ?>
                                                                <i class="fas fa-circle completed"></i> Completed
                                                            <?php endif; ?>
                                                        </span>
                                                    </p>
                                                </div>
                                                <div class="content-actions">
                                                    <span class="btn btn-sm btn-outline">
                                                        <i class="fas fa-arrow-right"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <p>You haven't started any content yet. Browse content from your subscribed teachers!</p>
                                    <a href="<?= BASE_PATH ?>student/content.php" class="btn btn-primary">
                                        Browse Content
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recommended Teachers -->
            <div class="card">
                <div class="card-header">
                    <h2>Recommended Teachers</h2>
                    <a href="<?= BASE_PATH ?>student/teachers.php" class="view-all">View All</a>
                </div>
                <div class="card-body">
                    <?php
                    // Get recommended teachers (those not subscribed to)
                    $recommendedTeachers = $db->select(
                        "SELECT t.*, u.username, 
                                (SELECT COUNT(*) FROM subscriptions WHERE teacher_id = t.id) as subscriber_count,
                                (SELECT COUNT(*) FROM posts WHERE teacher_id = t.id) as post_count
                         FROM teachers t
                         JOIN users u ON t.user_id = u.id
                         WHERE t.verification_status = 'verified'
                         AND t.id NOT IN (
                             SELECT teacher_id FROM subscriptions WHERE student_id = :student_id
                         )
                         ORDER BY t.rating DESC, subscriber_count DESC
                         LIMIT 4",
                        ['student_id' => $student['id']]
                    );
                    ?>
                    
                    <?php if (!empty($recommendedTeachers)): ?>
                        <div class="teacher-grid">
                            <?php foreach ($recommendedTeachers as $teacher): ?>
                                <?php
                                // Setup data for the teacher-card component
                                $teacherData = [
                                    'id' => $teacher['id'],
                                    'username' => $teacher['username'],
                                    'subject' => $teacher['subject'],
                                    'experience' => $teacher['experience'],
                                    'rating' => $teacher['rating'],
                                    'review_count' => $teacher['subscriber_count'] ?? 0,
                                    'bio' => $teacher['bio'],
                                    'verification_status' => $teacher['verification_status']
                                ];
                                ?>
                                <div class="teacher-card-wrapper">
                                    <?php 
                                    // Include the teacher card component
                                    $teacher = $teacherData;
                                    $isSubscribed = false;
                                    include '../components/teacher-card.php'; 
                                    ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                            <p>No recommended teachers available at this time. Check back later!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .dashboard {
        padding: 2rem 0;
    }
    
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .dashboard-actions {
        display: flex;
        gap: 1rem;
    }
    
    .list-group {
        border-radius: 0.25rem;
        overflow: hidden;
    }
    
    .list-group-item {
        border: none;
        border-bottom: 1px solid #eee;
        padding: 1rem;
        color: #333;
        text-decoration: none;
    }
    
    .list-group-item:last-child {
        border-bottom: none;
    }
    
    .list-group-item:hover {
        background-color: #f8f9fa;
    }
    
    .list-item-content {
        display: flex;
        align-items: center;
    }
    
    .content-type-icon {
        font-size: 1.5rem;
        margin-right: 1rem;
        color: #4a6bdf;
    }
    
    .content-type-icon .fa-file-pdf {
        color: #dc3545;
    }
    
    .content-type-icon .fa-file-video {
        color: #28a745;
    }
    
    .content-details {
        flex: 1;
    }
    
    .content-details h4 {
        margin: 0 0 0.25rem;
        font-size: 1rem;
    }
    
    .content-details p {
        margin: 0;
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .content-actions {
        margin-left: 1rem;
    }
    
    .teacher-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1.5rem;
    }
    
    .status i.not-started {
        color: #dc3545;
    }
    
    .status i.in-progress {
        color: #ffc107;
    }
    
    .status i.completed {
        color: #28a745;
    }
    
    .row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .row {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include '../components/footer.php'; ?>