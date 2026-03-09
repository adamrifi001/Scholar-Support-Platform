<?php
require_once 'includes/config.php';

// Get post ID from URL
$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$postId) {
    setFlashMessage('danger', 'Invalid content ID.');
    redirect('index.php');
}

// Get post data with teacher info
$post = $db->selectOne(
    "SELECT p.*, t.subject, t.id as teacher_id, t.user_id as teacher_user_id, u.username as teacher_name
     FROM posts p 
     JOIN teachers t ON p.teacher_id = t.id 
     JOIN users u ON t.user_id = u.id
     WHERE p.id = :id",
    ['id' => $postId]
);

if (!$post) {
    setFlashMessage('danger', 'Content not found.');
    redirect('index.php');
}

// Check if user has access to this content
$canView = false;
$isTeacherOwner = false;

// Public content can be viewed by anyone
if ($post['visibility'] === 'public') {
    $canView = true;
} 
// Private content requires subscription or ownership
else if ($auth->isLoggedIn()) {
    if ($auth->getUserRole() === 'admin') {
        $canView = true;
    } else if ($auth->getUserRole() === 'teacher') {
        $teacher = $db->selectOne(
            "SELECT * FROM teachers WHERE user_id = :user_id",
            ['user_id' => $auth->getCurrentUser()['id']]
        );
        
        if ($teacher && $teacher['id'] === $post['teacher_id']) {
            $canView = true;
            $isTeacherOwner = true;
        }
    } else if ($auth->getUserRole() === 'student') {
        $student = $db->selectOne(
            "SELECT * FROM students WHERE user_id = :user_id",
            ['user_id' => $auth->getCurrentUser()['id']]
        );
        
        if ($student) {
            $subscription = $db->selectOne(
                "SELECT * FROM subscriptions WHERE student_id = :student_id AND teacher_id = :teacher_id",
                ['student_id' => $student['id'], 'teacher_id' => $post['teacher_id']]
            );
            
            $canView = !empty($subscription);
        }
    }
}

// If no access, redirect with message
if (!$canView) {
    setFlashMessage('danger', 'You need to subscribe to this teacher to view this content.');
    redirect('teachers.php');
}

// Get related content by the same teacher
$relatedContent = $db->select(
    "SELECT * FROM posts 
     WHERE teacher_id = :teacher_id AND id != :post_id
     ORDER BY created_at DESC 
     LIMIT 3",
    ['teacher_id' => $post['teacher_id'], 'post_id' => $postId]
);

$pageTitle = htmlspecialchars($post['title']) . " - Content";
include 'components/header.php';
?>

<div class="content-page">
    <div class="container">
        <div class="content-header">
            <nav class="breadcrumb">
                <a href="<?= BASE_PATH ?>index.php">Home</a> &raquo;
                <?php if ($isTeacherOwner): ?>
                    <a href="<?= BASE_PATH ?>teacher/content.php">My Content</a> &raquo;
                <?php else: ?>
                    <a href="<?= BASE_PATH ?>content.php">Content</a> &raquo;
                <?php endif; ?>
                <span><?= htmlspecialchars($post['title']) ?></span>
            </nav>
            
            <h1><?= htmlspecialchars($post['title']) ?></h1>
            
            <div class="content-meta">
                <span class="author">
                    <i class="fas fa-user"></i> By <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $post['teacher_id'] ?>"><?= htmlspecialchars($post['teacher_name']) ?></a>
                </span>
                
                <span class="subject">
                    <i class="fas fa-book"></i> <?= htmlspecialchars($post['subject']) ?>
                </span>
                
                <span class="date">
                    <i class="fas fa-calendar-alt"></i> <?= formatDate($post['created_at']) ?>
                </span>
                
                <span class="downloads">
                    <i class="fas fa-download"></i> <?= $post['download_count'] ?> downloads
                </span>
            </div>
        </div>
        
        <div class="content-main">
            <div class="content-description">
                <h2>Description</h2>
                <div class="description-text">
                    <?= nl2br(htmlspecialchars($post['description'])) ?>
                </div>
            </div>
            
            <div class="content-preview">
    <?php 
    // Get file extension
    $fileExtension = strtolower(pathinfo($post['file_path'], PATHINFO_EXTENSION));
    
    // Only show PDF viewer for PDF files
    if ($post['content_type'] === 'pdf' || $fileExtension === 'pdf'): 
    ?>
        <div class="pdf-container">
            <iframe src="<?= BASE_PATH ?>download.php?id=<?= $postId ?>&view=1" width="100%" height="600px" frameborder="0"></iframe>
        </div>
    <?php 
    // Only show video player for video files
    elseif ($post['content_type'] === 'video' || in_array($fileExtension, ['mp4', 'webm', 'ogg'])): 
    ?>
        <div class="video-container">
            <video controls width="100%">
                <source src="<?= BASE_PATH ?>download.php?id=<?= $postId ?>&view=1" type="video/<?= $fileExtension ?>">
                Your browser does not support the video tag.
            </video>
        </div>
    <?php 
    // For all other file types, show an appropriate icon and message
    else: 
        // Choose an appropriate icon based on file type
        $fileIcon = 'fa-file'; // Default file icon
        
        if ($fileExtension === 'docx' || $fileExtension === 'doc') {
            $fileIcon = 'fa-file-word';
            $fileType = 'Word Document';
        } elseif ($fileExtension === 'xlsx' || $fileExtension === 'xls') {
            $fileIcon = 'fa-file-excel';
            $fileType = 'Excel Spreadsheet';
        } elseif ($fileExtension === 'pptx' || $fileExtension === 'ppt') {
            $fileIcon = 'fa-file-powerpoint';
            $fileType = 'PowerPoint Presentation';
        } elseif (in_array($fileExtension, ['zip', 'rar', '7z'])) {
            $fileIcon = 'fa-file-archive';
            $fileType = 'Archive File';
        } elseif (in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif'])) {
            $fileIcon = 'fa-file-image';
            $fileType = 'Image File';
        } else {
            $fileType = 'Document';
        }
    ?>
        <div class="file-preview">
            <div class="file-icon">
                <i class="fas <?= $fileIcon ?> fa-5x"></i>
            </div>
            <h3><?= htmlspecialchars($fileName ?? basename($post['file_path'])) ?></h3>
            <p class="file-message">
                <?= $fileType ?> (<?= strtoupper($fileExtension) ?>) - 
                <?= formatFileSize($post['file_size'] ?? filesize($_SERVER['DOCUMENT_ROOT'] . UPLOADS_PATH . $post['file_path'])) ?>
            </p>
            <p>This file type cannot be previewed directly in the browser.</p>
            <div class="download-prompt">
                <a href="<?= BASE_PATH ?>download.php?id=<?= $postId ?>" class="btn btn-primary">
                    <i class="fas fa-download"></i> Download File to View
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>
            
            <div class="content-actions">
                <a href="<?= BASE_PATH ?>download.php?id=<?= $postId ?>" class="btn btn-primary">
                    <i class="fas fa-download"></i> Download
                </a>
                
                <?php if (!$isTeacherOwner && $auth->isLoggedIn()): ?>
                    <a href="<?= BASE_PATH ?>messages.php?user_id=<?= $post['teacher_user_id'] ?>" class="btn btn-outline">
                        <i class="fas fa-comment"></i> Contact Teacher
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!empty($relatedContent)): ?>
        <div class="related-content">
            <h2>More from this Teacher</h2>
            <div class="related-grid">
                <?php foreach ($relatedContent as $related): ?>
                    <div class="content-card">
                        <div class="content-type">
                            <?php if ($related['content_type'] === 'pdf'): ?>
                                <i class="fas fa-file-pdf"></i>
                            <?php elseif ($related['content_type'] === 'video'): ?>
                                <i class="fas fa-file-video"></i>
                            <?php else: ?>
                                <i class="fas fa-file"></i>
                            <?php endif; ?>
                        </div>
                        <div class="content-info">
                            <h3><?= htmlspecialchars($related['title']) ?></h3>
                            <p><?= truncateText($related['description'], 100) ?></p>
                            <div class="content-meta">
                                <span class="date"><i class="fas fa-calendar-alt"></i> <?= formatDate($related['created_at']) ?></span>
                                <span class="downloads"><i class="fas fa-download"></i> <?= $related['download_count'] ?> downloads</span>
                            </div>
                        </div>
                        <div class="content-actions">
                            <a href="<?= BASE_PATH ?>view.php?id=<?= $related['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="<?= BASE_PATH ?>download.php?id=<?= $related['id'] ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .content-page {
        padding: 2rem 0;
    }
    
    .breadcrumb {
        margin-bottom: 1rem;
        color: #6c757d;
    }
    
    .breadcrumb a {
        color: #4a6bdf;
        text-decoration: none;
    }
    
    .breadcrumb a:hover {
        text-decoration: underline;
    }
    
    .content-header {
        margin-bottom: 2rem;
    }
    
    .content-header h1 {
        margin-bottom: 0.5rem;
    }
    
    .content-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        color: #6c757d;
    }
    
    .content-meta a {
        color: #4a6bdf;
        text-decoration: none;
    }
    
    .content-meta a:hover {
        text-decoration: underline;
    }
    
    .content-main {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        margin-bottom: 2rem;
    }
    
    .content-description {
        padding: 1.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .content-description h2 {
        margin-top: 0;
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }
    
    .description-text {
        line-height: 1.6;
    }
    
    .content-preview {
        padding: 1.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .pdf-container, .video-container {
        background-color: #f8f9fa;
        border-radius: 0.25rem;
        overflow: hidden;
    }
    
    .file-preview {
        text-align: center;
        padding: 3rem;
        background-color: #f8f9fa;
        border-radius: 0.25rem;
        color: #6c757d;
    }
    
    .content-actions {
        padding: 1.5rem;
        display: flex;
        gap: 1rem;
    }
    
    .related-content {
        margin-top: 2rem;
    }
    
    .related-content h2 {
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .related-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
    }
    
    .content-card {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
    }
    
    .content-type {
        font-size: 2rem;
        margin-bottom: 1rem;
        color: #4a6bdf;
    }
    
    .content-type .fa-file-pdf {
        color: #dc3545;
    }
    
    .content-type .fa-file-video {
        color: #28a745;
    }
    
    .content-info {
        flex-grow: 1;
    }
    
    .content-info h3 {
        margin-top: 0;
        margin-bottom: 0.5rem;
    }
    
    .content-info p {
        color: #6c757d;
        margin-bottom: 1rem;
    }
    
    .content-card .content-meta {
        margin-bottom: 1rem;
    }
    
    .content-card .content-actions {
        padding: 0;
        margin-top: 1rem;
    }
    .file-preview {
    text-align: center;
    padding: 3rem;
    background-color: #f8f9fa;
    border-radius: 0.25rem;
    color: #6c757d;
}

.file-icon {
    margin-bottom: 1.5rem;
}

.file-icon .fa-file-word {
    color: #2b579a;
}

.file-icon .fa-file-excel {
    color: #217346;
}

.file-icon .fa-file-powerpoint {
    color: #d24726;
}

.file-icon .fa-file-image {
    color: #4a6bdf;
}

.file-icon .fa-file-archive {
    color: #f7b731;
}

.file-preview h3 {
    margin-bottom: 0.5rem;
    word-break: break-all;
}

.file-message {
    margin-bottom: 1.5rem;
}

.download-prompt {
    margin-top: 1.5rem;
}
    
    @media (max-width: 768px) {
        .content-meta {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .related-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include 'components/footer.php'; ?>