<?php
require_once 'includes/config.php';
    // Get current user if logged in
$user = $auth->getCurrentUser();
$userRole = $user ? $auth->getUserRole() : '';
$isAdmin = ($userRole === 'admin');
// Get the teacher ID from the URL if provided
$teacherId = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : 0;
// Prepare content query
$params = [];
$whereClause = '';
if ($teacherId) {
    // Get content from a specific teacher
    $whereClause = 'WHERE p.teacher_id = :teacher_id';
    $params['teacher_id'] = $teacherId;
    
    // Get teacher info
    $teacher = $db->selectOne(
        "SELECT t.*, u.username, u.email 
         FROM teachers t
         JOIN users u ON t.user_id = u.id
         WHERE t.id = :id",
        ['id' => $teacherId]
    );
    
    if (!$teacher) {
        setFlashMessage('danger', 'Teacher not found.');
        redirect('index.php');
    }
    
    // Check if the teacher is verified, unless viewer is admin or the teacher themselves
    if ($teacher['verification_status'] !== 'verified' && !$isAdmin && (!$user || $teacher['user_id'] != $user['id'])) {
        setFlashMessage('info', 'This teacher has not been verified yet.');
        redirect('index.php');
    }
    
    $pageTitle = 'Content from ' . htmlspecialchars($teacher['username']);
} else {
    // List all public content from verified teachers
    if ($isAdmin) {
        // Admins can see all content
        $whereClause = '';
    } else {
        $whereClause = 'WHERE p.visibility = "public" AND t.verification_status = "verified"';
    }
    
    $pageTitle = 'Educational Content';
}
// Get posts based on filters
$posts = $db->select(
    "SELECT p.*, t.id as teacher_id, t.subject, t.verification_status,
            u.username as teacher_name
     FROM posts p
     JOIN teachers t ON p.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     $whereClause
     ORDER BY p.created_at DESC",
    $params
);
// Get post ID from URL and redirect to view.php
$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($postId) {
    redirect('view.php?id=' . $postId);
} else {
    // If no ID is provided, this might be the content listing page
    $pageTitle = "Educational Content - " . APP_NAME;
    include 'components/header.php';
    
    // Get featured content (public)
    $featuredContent = $db->select(
        "SELECT p.*, t.subject, t.id as teacher_id, u.username as teacher_name
         FROM posts p 
         JOIN teachers t ON p.teacher_id = t.id 
         JOIN users u ON t.user_id = u.id
         WHERE p.visibility = 'public' AND t.verification_status = 'verified'
         ORDER BY p.created_at DESC
         LIMIT 12"
    );
    
    // Display content listing here
    ?>
    <div class="content-listing-page">
        <div class="container">
            <div class="page-header">
                <h1>Educational Content</h1>
                <p>Browse our collection of educational materials from verified teachers</p>
            </div>
            
            <div class="content-grid">
                <?php if (!empty($featuredContent)): ?>
                    <?php foreach ($featuredContent as $post): ?>
                        <div class="content-card">
                            <div class="content-type">
                                <?php if ($post['content_type'] === 'pdf'): ?>
                                    <i class="fas fa-file-pdf"></i>
                                <?php elseif ($post['content_type'] === 'video'): ?>
                                    <i class="fas fa-file-video"></i>
                                <?php else: ?>
                                    <i class="fas fa-file"></i>
                                <?php endif; ?>
                            </div>
                            <div class="content-info">
                                <h3><?= htmlspecialchars($post['title']) ?></h3>
                                <p><?= truncateText($post['description'], 100) ?></p>
                                <div class="content-meta">
                                    <span class="author">By: <?= htmlspecialchars($post['teacher_name']) ?></span>
                                    <span class="date"><i class="fas fa-calendar-alt"></i> <?= formatDate($post['created_at']) ?></span>
                                    <span class="downloads"><i class="fas fa-download"></i> <?= $post['download_count'] ?> downloads</span>
                                </div>
                            </div>
                            <div class="content-actions">
                                <a href="<?= BASE_PATH ?>view.php?id=<?= $post['id'] ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="<?= BASE_PATH ?>download.php?id=<?= $post['id'] ?>" class="btn btn-outline btn-sm">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <p>No public content available yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <style>
        .content-listing-page {
            padding: 2rem 0;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            margin-bottom: 0.5rem;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        /* Rest of your styles from your original content.php file */
    </style>
    
    <?php include 'components/footer.php';
}
?>