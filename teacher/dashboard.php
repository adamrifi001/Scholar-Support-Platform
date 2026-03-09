<?php
require_once '../includes/config.php';

// Ensure user is logged in and is a teacher
$auth->requireRole('teacher');

// Get current user
$user = $auth->getCurrentUser();

// Get teacher info
$teacher = $db->selectOne(
    "SELECT * FROM teachers WHERE user_id = :user_id",
    ['user_id' => $user['id']]
);

if (!$teacher) {
    setFlashMessage('danger', 'Teacher profile not found.');
    redirect('index.php');
}

// Get teacher statistics
$subscriptionCount = $db->selectOne(
    "SELECT COUNT(*) as count FROM subscriptions WHERE teacher_id = :teacher_id",
    ['teacher_id' => $teacher['id']]
);

$postCount = $db->selectOne(
    "SELECT COUNT(*) as count FROM posts WHERE teacher_id = :teacher_id",
    ['teacher_id' => $teacher['id']]
);

$downloadCount = $db->selectOne(
    "SELECT SUM(download_count) as total FROM posts WHERE teacher_id = :teacher_id",
    ['teacher_id' => $teacher['id']]
);

// Get recent subscribers
$recentSubscribers = $db->select(
    "SELECT s.*, u.username, u.profile_image, stu.scholar_level
     FROM subscriptions s
     JOIN students stu ON s.student_id = stu.id
     JOIN users u ON stu.user_id = u.id
     WHERE s.teacher_id = :teacher_id
     ORDER BY s.created_at DESC
     LIMIT 5",
    ['teacher_id' => $teacher['id']]
);

// Get recent posts
$recentPosts = $db->select(
    "SELECT p.*, 
            (SELECT COUNT(*) FROM student_progress WHERE post_id = p.id) as student_views
     FROM posts p
     WHERE p.teacher_id = :teacher_id
     ORDER BY p.created_at DESC
     LIMIT 5",
    ['teacher_id' => $teacher['id']]
);

// Get unread messages count
$unreadMessages = $db->selectOne(
    "SELECT COUNT(*) as count FROM messages 
     WHERE receiver_id = :user_id AND is_read = 0",
    ['user_id' => $user['id']]
);

$pageTitle = "Teacher Dashboard - Scholar Support";
include '../components/header.php';
?>

<div class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <h1>Teacher Dashboard</h1>
            <div class="dashboard-actions">
                <a href="<?= BASE_PATH ?>teacher/content.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Upload Content
                </a>
                <a href="<?= BASE_PATH ?>teacher/students.php" class="btn btn-outline">
                    <i class="fas fa-users"></i> My Students
                </a>
            </div>
        </div>
        
        <?php if ($teacher['verification_status'] !== 'verified'): ?>
            <div class="alert <?= $teacher['verification_status'] === 'pending' ? 'alert-warning' : 'alert-danger' ?>">
                <?php if ($teacher['verification_status'] === 'pending'): ?>
                    <p><i class="fas fa-exclamation-triangle"></i> <strong>Your account is pending verification.</strong> Some features may be limited until an administrator verifies your account.</p>
                <?php else: ?>
                    <p><i class="fas fa-times-circle"></i> <strong>Your account verification was rejected.</strong> Please contact support for more information.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Dashboard Stats -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $subscriptionCount['count'] ?? 0 ?></h3>
                    <p>Subscribers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #28a745;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $postCount['count'] ?? 0 ?></h3>
                    <p>Content Items</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #17a2b8;">
                    <i class="fas fa-download"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $downloadCount['total'] ?? 0 ?></h3>
                    <p>Total Downloads</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #ffc107;">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($teacher['rating'], 1) ?></h3>
                    <p>Rating</p>
                </div>
            </div>
        </div>
        
        <!-- Profile Status -->
        <div class="profile-status">
            <div class="profile-info">
                <div class="profile-avatar">
                    <img src="<?= $user['profile_image'] ? (UPLOADS_PATH . $user['profile_image']) : (IMAGES_PATH . 'default-avatar.png') ?>" alt="<?= htmlspecialchars($user['username']) ?>">
                </div>
                <div class="profile-details">
                    <h2><?= htmlspecialchars($user['username']) ?></h2>
                    <p class="subject"><?= htmlspecialchars($teacher['subject']) ?></p>
                    <p><?= $teacher['experience'] ?> years of experience</p>
                    <div class="rating">
                        <?= formatStars($teacher['rating']) ?>
                    </div>
                </div>
            </div>
            <div class="profile-actions">
                <a href="<?= BASE_PATH ?>profile.php" class="btn btn-outline">
                    <i class="fas fa-edit"></i> Edit Profile
                </a>
                <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $teacher['id'] ?>" class="btn btn-outline">
                    <i class="fas fa-eye"></i> View Public Profile
                </a>
            </div>
        </div>
        
        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <div class="row">
                <!-- Recent Subscribers -->
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h2>Recent Subscribers</h2>
                            <a href="<?= BASE_PATH ?>teacher/students.php" class="view-all">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentSubscribers)): ?>
                                <div class="list-group">
                                    <?php foreach ($recentSubscribers as $subscriber): ?>
                                        <a href="<?= BASE_PATH ?>messages.php?user_id=<?= $subscriber['user_id'] ?>" class="list-group-item">
                                            <div class="subscriber-item">
                                                <div class="subscriber-avatar">
                                                    <img src="<?= $subscriber['profile_image'] ? (UPLOADS_PATH . $subscriber['profile_image']) : (IMAGES_PATH . 'default-avatar.png') ?>" alt="<?= htmlspecialchars($subscriber['username']) ?>">
                                                </div>
                                                <div class="subscriber-info">
                                                    <h4><?= htmlspecialchars($subscriber['username']) ?></h4>
                                                    <p>
                                                        <span class="scholar-level">
                                                            <?= ucfirst($subscriber['scholar_level']) ?> Student
                                                        </span>
                                                    </p>
                                                    <p class="subscription-date">
                                                        Subscribed on <?= formatDate($subscriber['created_at']) ?>
                                                    </p>
                                                </div>
                                                <div class="subscriber-actions">
                                                    <span class="btn btn-sm btn-outline">
                                                        <i class="fas fa-comment"></i> Message
                                                    </span>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <p>You don't have any subscribers yet.</p>
                                    <p>Add some quality content to attract students!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Content -->
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h2>Recent Content</h2>
                            <a href="<?= BASE_PATH ?>teacher/content.php" class="view-all">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentPosts)): ?>
                                <div class="list-group">
                                    <?php foreach ($recentPosts as $post): ?>
                                        <a href="<?= BASE_PATH ?>content.php?id=<?= $post['id'] ?>" class="list-group-item">
                                            <div class="content-item">
                                                <div class="content-type">
                                                    <?php if ($post['content_type'] === 'pdf'): ?>
                                                        <i class="fas fa-file-pdf"></i>
                                                    <?php elseif ($post['content_type'] === 'video'): ?>
                                                        <i class="fas fa-file-video"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="content-info">
                                                    <h4><?= htmlspecialchars($post['title']) ?></h4>
                                                    <p class="content-meta">
                                                        <span class="visibility">
                                                            <?php if ($post['visibility'] === 'public'): ?>
                                                                <i class="fas fa-globe"></i> Public
                                                            <?php else: ?>
                                                                <i class="fas fa-lock"></i> Subscribers Only
                                                            <?php endif; ?>
                                                        </span>
                                                        <span class="dot">·</span>
                                                        <span class="views">
                                                            <i class="fas fa-eye"></i> <?= $post['student_views'] ?? 0 ?> views
                                                        </span>
                                                        <span class="dot">·</span>
                                                        <span class="downloads">
                                                            <i class="fas fa-download"></i> <?= $post['download_count'] ?? 0 ?> downloads
                                                        </span>
                                                    </p>
                                                    <p class="upload-date">
                                                        Uploaded on <?= formatDate($post['created_at']) ?>
                                                    </p>
                                                </div>
                                                <div class="content-actions">
                                                    <span class="btn btn-sm btn-outline">
                                                        <i class="fas fa-eye"></i> View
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
                                    <p>You haven't uploaded any content yet.</p>
                                    <a href="<?= BASE_PATH ?>teacher/content.php?action=new" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Upload Content
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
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
    
    /* Subscriber item styles */
    .subscriber-item, .content-item {
        display: flex;
        align-items: center;
    }
    
    .subscriber-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 1rem;
    }
    
    .subscriber-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .subscriber-info, .content-info {
        flex: 1;
    }
    
    .subscriber-info h4, .content-info h4 {
        margin: 0 0 0.25rem;
        font-size: 1rem;
    }
    
    .subscriber-info p, .content-info p {
        margin: 0;
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .subscriber-actions, .content-actions {
        margin-left: 1rem;
    }
    
    /* Content item styles */
    .content-type {
        font-size: 1.5rem;
        margin-right: 1rem;
        width: 40px;
        text-align: center;
    }
    
    .content-type .fa-file-pdf {
        color: #dc3545;
    }
    
    .content-type .fa-file-video {
        color: #28a745;
    }
    
    .dot {
        display: inline-block;
        margin: 0 0.25rem;
    }
    
    /* Profile status styles */
    .profile-status {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        padding: 1.5rem;
        margin-bottom: 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .profile-info {
        display: flex;
        align-items: center;
    }
    
    .profile-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 1.5rem;
    }
    
    .profile-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .profile-details h2 {
        margin: 0 0 0.25rem;
    }
    
    .profile-details p {
        margin: 0 0 0.25rem;
    }
    
    .profile-details .subject {
        font-weight: bold;
        color: #4a6bdf;
    }
    
    .profile-actions {
        display: flex;
        gap: 1rem;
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
        
        .profile-status {
            flex-direction: column;
            text-align: center;
        }
        
        .profile-info {
            flex-direction: column;
            margin-bottom: 1rem;
        }
        
        .profile-avatar {
            margin-right: 0;
            margin-bottom: 1rem;
        }
        
        .row {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include '../components/footer.php'; ?>