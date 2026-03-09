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

// Check if teacher_id is provided
if (!isset($_GET['teacher_id']) && !isset($_POST['teacher_id'])) {
    setFlashMessage('danger', 'No teacher specified.');
    redirect('student/teachers.php');
}

$teacherId = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : (int)$_POST['teacher_id'];

// Check if the teacher exists and is verified
$teacher = $db->selectOne(
    "SELECT t.*, u.username 
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     WHERE t.id = :id AND t.verification_status = 'verified'",
    ['id' => $teacherId]
);

if (!$teacher) {
    setFlashMessage('danger', 'Invalid or unverified teacher.');
    redirect('student/teachers.php');
}

// Check if already subscribed
$existingSubscription = $db->selectOne(
    "SELECT * FROM subscriptions WHERE student_id = :student_id AND teacher_id = :teacher_id",
    ['student_id' => $student['id'], 'teacher_id' => $teacherId]
);

if ($existingSubscription) {
    setFlashMessage('info', 'You are already subscribed to this teacher.');
    redirect('student/teacher-content.php?id=' . $teacherId);
}

// Handle subscription submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create subscription
    $subscriptionData = [
        'student_id' => $student['id'],
        'teacher_id' => $teacherId,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $subscriptionId = $db->insert('subscriptions', $subscriptionData);
    
    if ($subscriptionId) {
        // Create student progress entries for all posts by this teacher
        $teacherPosts = $db->select(
            "SELECT id FROM posts WHERE teacher_id = :teacher_id",
            ['teacher_id' => $teacherId]
        );
        
        foreach ($teacherPosts as $post) {
            $progressData = [
                'student_id' => $student['id'],
                'post_id' => $post['id'],
                'progress' => 'not_started',
                'last_accessed' => null
            ];
            
            $db->insert('student_progress', $progressData);
        }
        
        setFlashMessage('success', 'You have successfully subscribed to ' . htmlspecialchars($teacher['username']) . '.');
        redirect('student/teacher-content.php?id=' . $teacherId);
    } else {
        setFlashMessage('danger', 'Failed to create subscription. Please try again.');
        redirect('teacher/profile.php?id=' . $teacherId);
    }
}

$pageTitle = "Subscribe to " . htmlspecialchars($teacher['username']) . " - Scholar Support";
include '../components/header.php';
?>

<div class="subscribe-page">
    <div class="container">
        <div class="page-header">
            <h1>Subscribe to <?= htmlspecialchars($teacher['username']) ?></h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $teacherId ?>" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Teacher Profile
                </a>
            </div>
        </div>
        
        <div class="subscription-card">
            <div class="subscription-header">
                <div class="teacher-avatar">
                    <img src="<?= IMAGES_PATH ?>default-avatar.png" alt="<?= htmlspecialchars($teacher['username']) ?>">
                </div>
                <h2><?= htmlspecialchars($teacher['username']) ?></h2>
                <p class="teacher-subject"><?= htmlspecialchars($teacher['subject']) ?></p>
                
                <div class="teacher-rating">
                    <?= formatStars($teacher['rating']) ?>
                    <span>(<?= number_format($teacher['rating'], 1) ?> rating)</span>
                </div>
            </div>
            
            <div class="subscription-body">
                <div class="teacher-info">
                    <div class="info-item">
                        <i class="fas fa-briefcase"></i>
                        <span><?= $teacher['experience'] ?> years of teaching experience</span>
                    </div>
                    
                    <?php
                    // Get content count
                    $contentCount = $db->selectOne(
                        "SELECT COUNT(*) as count FROM posts WHERE teacher_id = :teacher_id",
                        ['teacher_id' => $teacherId]
                    );
                    ?>
                    
                    <div class="info-item">
                        <i class="fas fa-book"></i>
                        <span><?= $contentCount['count'] ?? 0 ?> educational content items</span>
                    </div>
                    
                    <?php
                    // Get subscriber count
                    $subscriberCount = $db->selectOne(
                        "SELECT COUNT(*) as count FROM subscriptions WHERE teacher_id = :teacher_id",
                        ['teacher_id' => $teacherId]
                    );
                    ?>
                    
                    <div class="info-item">
                        <i class="fas fa-users"></i>
                        <span><?= $subscriberCount['count'] ?? 0 ?> students subscribed</span>
                    </div>
                </div>
                
                <div class="teacher-bio">
                    <h3>About <?= htmlspecialchars($teacher['username']) ?></h3>
                    <p><?= nl2br(htmlspecialchars($teacher['bio'] ?? 'No bio available.')) ?></p>
                </div>
                
                <div class="subscription-benefits">
                    <h3>Benefits of Subscribing</h3>
                    <ul>
                        <li><i class="fas fa-check"></i> Access to all educational content</li>
                        <li><i class="fas fa-check"></i> Direct messaging with the teacher</li>
                        <li><i class="fas fa-check"></i> Progress tracking for all content</li>
                        <li><i class="fas fa-check"></i> Notifications on new content</li>
                    </ul>
                </div>
                
                <div class="subscription-action">
                    <form method="POST" action="">
                        <input type="hidden" name="teacher_id" value="<?= $teacherId ?>">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus"></i> Subscribe Now
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <?php
        // Get some sample content
        $sampleContent = $db->select(
            "SELECT p.* 
             FROM posts p
             WHERE p.teacher_id = :teacher_id AND p.visibility = 'public'
             ORDER BY p.created_at DESC
             LIMIT 3",
            ['teacher_id' => $teacherId]
        );
        
        if (!empty($sampleContent)):
        ?>
        <div class="sample-content">
            <h2>Sample Content from <?= htmlspecialchars($teacher['username']) ?></h2>
            <div class="content-grid">
                <?php foreach ($sampleContent as $post): ?>
                    <div class="content-card">
                        <div class="content-type <?= $post['content_type'] ?>">
                            <?php if ($post['content_type'] === 'pdf'): ?>
                                <i class="fas fa-file-pdf"></i>
                            <?php elseif ($post['content_type'] === 'video'): ?>
                                <i class="fas fa-file-video"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="content-details">
                            <h3><?= htmlspecialchars($post['title']) ?></h3>
                            <p><?= htmlspecialchars(truncateText($post['description'], 150)) ?></p>
                            <div class="content-meta">
                                <span><i class="fas fa-calendar"></i> <?= formatDate($post['created_at']) ?></span>
                                <span><i class="fas fa-download"></i> <?= $post['download_count'] ?> downloads</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .subscribe-page {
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
    
    .subscription-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        margin-bottom: 2rem;
        overflow: hidden;
    }
    
    .subscription-header {
        background-color: #4a6bdf;
        color: white;
        padding: 2rem;
        text-align: center;
    }
    
    .teacher-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        overflow: hidden;
        margin: 0 auto 1rem;
        border: 3px solid white;
    }
    
    .teacher-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .subscription-header h2 {
        margin: 0 0 0.5rem;
    }
    
    .teacher-subject {
        margin: 0 0 1rem;
        opacity: 0.9;
    }
    
    .teacher-rating {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
    }
    
    .star {
        color: #ffc107;
    }
    
    .subscription-body {
        padding: 2rem;
    }
    
    .teacher-info {
        margin-bottom: 1.5rem;
    }
    
    .info-item {
        display: flex;
        align-items: center;
        margin-bottom: 0.75rem;
    }
    
    .info-item i {
        width: 1.5rem;
        margin-right: 0.75rem;
        color: #4a6bdf;
    }
    
    .teacher-bio {
        margin-bottom: 1.5rem;
    }
    
    .teacher-bio h3 {
        margin-top: 0;
        margin-bottom: 1rem;
        border-bottom: 1px solid #eee;
        padding-bottom: 0.5rem;
    }
    
    .subscription-benefits {
        margin-bottom: 1.5rem;
        background-color: #f8f9fa;
        padding: 1.5rem;
        border-radius: 0.25rem;
    }
    
    .subscription-benefits h3 {
        margin-top: 0;
        margin-bottom: 1rem;
    }
    
    .subscription-benefits ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .subscription-benefits li {
        margin-bottom: 0.75rem;
        display: flex;
        align-items: center;
    }
    
    .subscription-benefits li i {
        color: #28a745;
        margin-right: 0.75rem;
    }
    
    .subscription-action {
        text-align: center;
        margin-top: 2rem;
    }
    
    .sample-content {
        margin-top: 3rem;
    }
    
    .content-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 1.5rem;
    }
    
    .content-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        overflow: hidden;
    }
    
    .content-type {
        height: 150px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        background-color: #f8f9fa;
    }
    
    .content-type.pdf {
        color: #dc3545;
    }
    
    .content-type.video {
        color: #28a745;
    }
    
    .content-details {
        padding: 1.5rem;
    }
    
    .content-details h3 {
        margin: 0 0 0.75rem;
    }
    
    .content-details p {
        margin: 0 0 1rem;
        color: #6c757d;
    }
    
    .content-meta {
        display: flex;
        justify-content: space-between;
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
    }
</style>

<?php include '../components/footer.php'; ?>