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

// Get teacher ID from query params
$teacherId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$teacherId) {
    setFlashMessage('danger', 'Invalid teacher ID.');
    redirect('student/subscriptions.php');
}

// Check if student is subscribed to this teacher
$isSubscribed = $db->selectOne(
    "SELECT * FROM subscriptions WHERE student_id = :student_id AND teacher_id = :teacher_id",
    ['student_id' => $student['id'], 'teacher_id' => $teacherId]
);

if (!$isSubscribed) {
    setFlashMessage('warning', 'You need to subscribe to this teacher first to view their content.');
    redirect('teacher/profile.php?id=' . $teacherId);
}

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
    redirect('student/subscriptions.php');
}

// Get all posts by the teacher
$posts = $db->select(
    "SELECT p.*, 
            (SELECT progress FROM student_progress WHERE student_id = :student_id AND post_id = p.id) as progress
     FROM posts p
     WHERE p.teacher_id = :teacher_id
     ORDER BY p.created_at DESC",
    ['teacher_id' => $teacherId, 'student_id' => $student['id']]
);

$pageTitle = "Content by " . htmlspecialchars($teacher['username']) . " - Scholar Support";
include '../components/header.php';
?>

<div class="teacher-content-page">
    <div class="container">
        <div class="page-header">
            <h1>Content by <?= htmlspecialchars($teacher['username']) ?></h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>student/subscriptions.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Subscriptions
                </a>
                <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $teacherId ?>" class="btn btn-primary">
                    <i class="fas fa-user"></i> View Teacher Profile
                </a>
            </div>
        </div>
        
        <!-- Teacher Info Card -->
        <div class="teacher-info-card">
            <div class="teacher-info-header">
                <div class="teacher-avatar">
                    <img src="<?= IMAGES_PATH ?>default-avatar.png" alt="<?= htmlspecialchars($teacher['username']) ?>">
                </div>
                <div class="teacher-main-info">
                    <h2><?= htmlspecialchars($teacher['username']) ?></h2>
                    <p class="teacher-subject"><?= htmlspecialchars($teacher['subject']) ?></p>
                    <div class="teacher-rating">
                        <?= formatStars($teacher['rating']) ?>
                        <span>(<?= $teacher['rating'] ?> rating)</span>
                    </div>
                </div>
                <div class="teacher-stats">
                    <div class="stat">
                        <div class="stat-value"><?= $teacher['experience'] ?></div>
                        <div class="stat-label">Years Experience</div>
                    </div>
                    <div class="stat">
                        <div class="stat-value"><?= count($posts) ?></div>
                        <div class="stat-label">Content Items</div>
                    </div>
                </div>
            </div>
            <div class="teacher-info-body">
                <p class="teacher-bio"><?= nl2br(htmlspecialchars($teacher['bio'] ?? 'No bio available.')) ?></p>
            </div>
        </div>
        
        <!-- Content Filters -->
        <div class="content-filters">
            <div class="filter-options">
                <button class="btn btn-outline active filter-btn" data-filter="all">All Content</button>
                <button class="btn btn-outline filter-btn" data-filter="pdf">PDF Files</button>
                <button class="btn btn-outline filter-btn" data-filter="video">Video Content</button>
                <button class="btn btn-outline filter-btn" data-filter="not_started">Not Started</button>
                <button class="btn btn-outline filter-btn" data-filter="in_progress">In Progress</button>
                <button class="btn btn-outline filter-btn" data-filter="completed">Completed</button>
            </div>
            <div class="search-box">
                <input type="text" id="content-search" class="form-control" placeholder="Search content...">
            </div>
        </div>
        
        <!-- Content List -->
        <?php if (!empty($posts)): ?>
            <div class="content-grid">
                <?php foreach ($posts as $post): ?>
                    <div class="content-card" 
                         data-type="<?= $post['content_type'] ?>" 
                         data-progress="<?= $post['progress'] ?? 'not_started' ?>"
                         data-title="<?= htmlspecialchars($post['title']) ?>"
                         data-description="<?= htmlspecialchars($post['description']) ?>">
                        <div class="content-icon">
                            <?php if ($post['content_type'] === 'pdf'): ?>
                                <i class="fas fa-file-pdf"></i>
                            <?php elseif ($post['content_type'] === 'video'): ?>
                                <i class="fas fa-file-video"></i>
                            <?php endif; ?>
                        </div>
                        <div class="content-info">
                            <h3><?= htmlspecialchars($post['title']) ?></h3>
                            <p class="content-description"><?= htmlspecialchars(truncateText($post['description'], 100)) ?></p>
                            <div class="content-meta">
                                <span class="content-date"><?= formatDate($post['created_at']) ?></span>
                                <span class="content-size"><?= formatFileSize($post['file_size']) ?></span>
                                <span class="content-downloads"><?= $post['download_count'] ?> downloads</span>
                            </div>
                        </div>
                        <div class="content-progress">
                            <?php if (($post['progress'] ?? 'not_started') === 'not_started'): ?>
                                <span class="progress-badge not-started">Not Started</span>
                            <?php elseif (($post['progress'] ?? '') === 'in_progress'): ?>
                                <span class="progress-badge in-progress">In Progress</span>
                            <?php elseif (($post['progress'] ?? '') === 'completed'): ?>
                                <span class="progress-badge completed">Completed</span>
                            <?php endif; ?>
                        </div>
                        <div class="content-actions">
                            <a href="<?= BASE_PATH ?>content.php?id=<?= $post['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="<?= BASE_PATH ?>download.php?id=<?= $post['id'] ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-folder-open"></i>
                </div>
                <h2>No Content Available</h2>
                <p>This teacher hasn't published any content yet. Check back later!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Filter functionality
    document.addEventListener('DOMContentLoaded', function() {
        const filterButtons = document.querySelectorAll('.filter-btn');
        const contentCards = document.querySelectorAll('.content-card');
        const searchInput = document.getElementById('content-search');
        
        // Filter by button
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                
                // Update active button
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Filter content cards
                contentCards.forEach(card => {
                    if (filter === 'all') {
                        card.style.display = '';
                    } else if (filter === 'pdf' || filter === 'video') {
                        card.style.display = card.getAttribute('data-type') === filter ? '' : 'none';
                    } else {
                        card.style.display = card.getAttribute('data-progress') === filter ? '' : 'none';
                    }
                });
                
                // Apply search filter as well
                applySearchFilter();
            });
        });
        
        // Search functionality
        searchInput.addEventListener('input', applySearchFilter);
        
        function applySearchFilter() {
            const searchValue = searchInput.value.toLowerCase();
            
            contentCards.forEach(card => {
                // Skip if already hidden by type/progress filter
                if (card.style.display === 'none') {
                    return;
                }
                
                const title = card.getAttribute('data-title').toLowerCase();
                const description = card.getAttribute('data-description').toLowerCase();
                
                if (title.includes(searchValue) || description.includes(searchValue)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    });
</script>

<style>
    .teacher-content-page {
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
    
    .teacher-info-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        margin-bottom: 2rem;
        overflow: hidden;
    }
    
    .teacher-info-header {
        display: flex;
        align-items: center;
        padding: 1.5rem;
        background-color: #f8f9fa;
        border-bottom: 1px solid #eee;
    }
    
    .teacher-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 1.5rem;
    }
    
    .teacher-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .teacher-main-info {
        flex: 1;
    }
    
    .teacher-main-info h2 {
        margin: 0 0 0.25rem;
    }
    
    .teacher-subject {
        color: #6c757d;
        margin: 0 0 0.5rem;
    }
    
    .teacher-stats {
        display: flex;
        gap: 1.5rem;
    }
    
    .stat {
        text-align: center;
    }
    
    .stat-value {
        font-size: 1.25rem;
        font-weight: bold;
        color: #4a6bdf;
    }
    
    .stat-label {
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .teacher-info-body {
        padding: 1.5rem;
    }
    
    .teacher-bio {
        margin: 0;
        line-height: 1.6;
    }
    
    .content-filters {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .filter-options {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .filter-btn {
        padding: 0.375rem 0.75rem;
        border-radius: 1.5rem;
    }
    
    .filter-btn.active {
        background-color: #4a6bdf;
        color: white;
    }
    
    .search-box {
        min-width: 250px;
    }
    
    .content-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 1.5rem;
    }
    
    .content-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        display: flex;
        padding: 1.25rem;
    }
    
    .content-icon {
        font-size: 2rem;
        margin-right: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 4rem;
    }
    
    .content-icon .fa-file-pdf {
        color: #dc3545;
    }
    
    .content-icon .fa-file-video {
        color: #28a745;
    }
    
    .content-info {
        flex: 1;
    }
    
    .content-info h3 {
        margin: 0 0 0.5rem;
        font-size: 1.1rem;
    }
    
    .content-description {
        margin: 0 0 0.5rem;
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .content-meta {
        font-size: 0.8rem;
        color: #6c757d;
        display: flex;
        gap: 1rem;
    }
    
    .content-progress {
        align-self: flex-start;
        margin-left: 1rem;
    }
    
    .progress-badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 1rem;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .progress-badge.not-started {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .progress-badge.in-progress {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .progress-badge.completed {
        background-color: #d4edda;
        color: #155724;
    }
    
    .content-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .teacher-info-header {
            flex-direction: column;
            text-align: center;
        }
        
        .teacher-avatar {
            margin: 0 auto 1rem;
        }
        
        .teacher-stats {
            margin-top: 1rem;
        }
        
        .content-filters {
            flex-direction: column;
            align-items: stretch;
        }
        
        .search-box {
            width: 100%;
        }
        
        .content-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include '../components/footer.php'; ?>