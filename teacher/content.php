<?php
require_once '../includes/config.php';
require_once '../includes/upload.php';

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

// Handle form actions
$action = $_GET['action'] ?? '';
$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Create file uploader
$uploader = new FileUploader(UPLOADS_DIR, ['pdf', 'mp4', 'docx', 'ppt', 'pptx']);

// Handle content creation/editing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    if (isset($_POST['create']) || isset($_POST['update'])) {
        // Validate input
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $visibility = $_POST['visibility'] ?? 'public';
        
        if (empty($title)) {
            $errors[] = 'Title is required';
        }
        
        if (empty($description)) {
            $errors[] = 'Description is required';
        }
        
        if (isset($_POST['create'])) {
            // For new content, check file upload
            if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'File is required';
            }
            
            if (empty($errors)) {
                $fileInfo = $uploader->upload($_FILES['file']);
                
                if ($fileInfo) {
                    // Determine content type based on file extension
                    $contentType = in_array($fileInfo['extension'], ['mp4']) ? 'video' : 'pdf';
                    
                    // Insert post record
                    $postData = [
                        'teacher_id' => $teacher['id'],
                        'title' => $title,
                        'description' => $description,
                        'content_type' => $contentType,
                        'file_path' => $fileInfo['filename'],
                        'file_size' => $fileInfo['size'],
                        'visibility' => $visibility,
                        'download_count' => 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    
                    $db->insert('posts', $postData);
                    setFlashMessage('success', 'Content created successfully.');
                    redirect('teacher/content.php');
                } else {
                    $errors = array_merge($errors, $uploader->getErrors());
                }
            }
        } elseif (isset($_POST['update']) && $postId) {
            // For updating existing content
            $post = $db->selectOne(
                "SELECT * FROM posts WHERE id = :id AND teacher_id = :teacher_id",
                ['id' => $postId, 'teacher_id' => $teacher['id']]
            );
            
            if (!$post) {
                setFlashMessage('danger', 'Content not found or you do not have permission to edit it.');
                redirect('teacher/content.php');
            }
            
            $updateData = [
                'title' => $title,
                'description' => $description,
                'visibility' => $visibility,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Check if a new file was uploaded
            if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $fileInfo = $uploader->upload($_FILES['file']);
                
                if ($fileInfo) {
                    // Determine content type based on file extension
                    $contentType = in_array($fileInfo['extension'], ['mp4']) ? 'video' : 'pdf';
                    
                    // Update file information
                    $updateData['content_type'] = $contentType;
                    $updateData['file_path'] = $fileInfo['filename'];
                    $updateData['file_size'] = $fileInfo['size'];
                    
                    // Delete old file
                    $uploader->deleteFile($post['file_path']);
                } else {
                    $errors = array_merge($errors, $uploader->getErrors());
                }
            }
            
            if (empty($errors)) {
                $db->update('posts', $updateData, 'id = :id', ['id' => $postId]);
                setFlashMessage('success', 'Content updated successfully.');
                redirect('teacher/content.php');
            }
        }
    } elseif (isset($_POST['delete'])) {
    // Delete content
    $deletePostId = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
    
    if (!$deletePostId) {
        setFlashMessage('danger', 'Invalid content ID.');
        redirect('teacher/content.php');
    }
    
    $post = $db->selectOne(
        "SELECT * FROM posts WHERE id = :id AND teacher_id = :teacher_id",
        ['id' => $deletePostId, 'teacher_id' => $teacher['id']]
    );
    
    if ($post) {
        // Delete file
        $uploader->deleteFile($post['file_path']);
        
        // Delete database record
        $db->delete('posts', 'id = :id', ['id' => $deletePostId]);
        
        setFlashMessage('success', 'Content deleted successfully.');
    } else {
        setFlashMessage('danger', 'Content not found or you do not have permission to delete it.');
    }
    
    redirect('teacher/content.php');
}
}

// Load content for editing if needed
$editPost = null;
if ($action === 'edit' && $postId) {
    $editPost = $db->selectOne(
        "SELECT * FROM posts WHERE id = :id AND teacher_id = :teacher_id",
        ['id' => $postId, 'teacher_id' => $teacher['id']]
    );
    
    if (!$editPost) {
        setFlashMessage('danger', 'Content not found or you do not have permission to edit it.');
        redirect('teacher/content.php');
    }
}

// Get all content for the teacher
$posts = $db->select(
    "SELECT p.*, 
            (SELECT COUNT(*) FROM student_progress WHERE post_id = p.id) as student_views
     FROM posts p
     WHERE p.teacher_id = :teacher_id
     ORDER BY p.created_at DESC",
    ['teacher_id' => $teacher['id']]
);

$pageTitle = ($action === 'new' || $action === 'edit') ? ($action === 'new' ? "Upload New Content" : "Edit Content") : "My Content";
include '../components/header.php';
?>

<div class="content-page">
    <div class="container">
        <div class="page-header">
            <h1><?= $pageTitle ?></h1>
            <div class="page-actions">
                <?php if ($action === 'new' || $action === 'edit'): ?>
                    <a href="<?= BASE_PATH ?>teacher/content.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Content
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_PATH ?>teacher/dashboard.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <a href="<?= BASE_PATH ?>teacher/content.php?action=new" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Upload New Content
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($action === 'new' || $action === 'edit'): ?>
            <!-- Content Form -->
            <div class="content-form-container">
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data" class="content-form">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="post_id" value="<?= $editPost['id'] ?>">
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="title">Title</label>
                                <input 
                                    type="text" 
                                    id="title" 
                                    name="title" 
                                    class="form-control" 
                                    value="<?= isset($editPost) ? htmlspecialchars($editPost['title']) : '' ?>"
                                    required
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea 
                                    id="description" 
                                    name="description" 
                                    class="form-control" 
                                    rows="5"
                                    required
                                ><?= isset($editPost) ? htmlspecialchars($editPost['description']) : '' ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="visibility">Visibility</label>
                                <select id="visibility" name="visibility" class="form-select">
                                    <option value="public" <?= (isset($editPost) && $editPost['visibility'] === 'public') ? 'selected' : '' ?>>Public (Anyone can view)</option>
                                    <option value="private" <?= (isset($editPost) && $editPost['visibility'] === 'private') ? 'selected' : '' ?>>Private (Subscribers only)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="file">
                                    <?php if ($action === 'new'): ?>
                                        File Upload (PDF, DOCX, MP4, PPT, PPTX)
                                    <?php else: ?>
                                        Replace File (optional)
                                    <?php endif; ?>
                                </label>
                                <input 
                                    type="file" 
                                    id="file" 
                                    name="file" 
                                    class="form-control"
                                    <?= $action === 'new' ? 'required' : '' ?>
                                >
                                <?php if ($action === 'edit'): ?>
                                    <p class="file-info">
                                        Current file: <?= $editPost['file_path'] ?> (<?= formatFileSize($editPost['file_size']) ?>)
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-actions">
                                <?php if ($action === 'new'): ?>
                                    <button type="submit" name="create" class="btn btn-primary">
                                        <i class="fas fa-upload"></i> Upload Content
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="update" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Content
                                    </button>
                                <?php endif; ?>
                                <a href="<?= BASE_PATH ?>teacher/content.php" class="btn btn-outline">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Content List -->
            <?php if (!empty($posts)): ?>
                <div class="content-list">
                    <?php foreach ($posts as $post): ?>
                        <div class="content-item">
                            <div class="content-type-icon">
                                <?php if ($post['content_type'] === 'pdf'): ?>
                                    <i class="fas fa-file-pdf"></i>
                                <?php elseif ($post['content_type'] === 'video'): ?>
                                    <i class="fas fa-file-video"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="content-details">
                                <h3><?= htmlspecialchars($post['title']) ?></h3>
                                <p class="content-description">
                                    <?= nl2br(htmlspecialchars(substr($post['description'], 0, 150))) ?><?= (strlen($post['description']) > 150 ? '...' : '') ?>
                                </p>
                                <div class="content-meta">
                                    <span class="visibility">
                                        <?php if ($post['visibility'] === 'public'): ?>
                                            <i class="fas fa-globe"></i> Public
                                        <?php else: ?>
                                            <i class="fas fa-lock"></i> Subscribers Only
                                        <?php endif; ?>
                                    </span>
                                    <span class="dot">·</span>
                                    <span class="file-info">
                                        <i class="fas fa-file"></i> <?= formatFileSize($post['file_size']) ?>
                                    </span>
                                    <span class="dot">·</span>
                                    <span class="views">
                                        <i class="fas fa-eye"></i> <?= $post['student_views'] ?? 0 ?> views
                                    </span>
                                    <span class="dot">·</span>
                                    <span class="downloads">
                                        <i class="fas fa-download"></i> <?= $post['download_count'] ?> downloads
                                    </span>
                                    <span class="dot">·</span>
                                    <span class="date">
                                        <i class="fas fa-calendar-alt"></i> <?= formatDate($post['created_at']) ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="content-actions">
                                <a href="<?= BASE_PATH ?>view.php?id=<?= $post['id'] ?>" class="btn btn-sm btn-outline">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="<?= BASE_PATH ?>teacher/content.php?action=edit&id=<?= $post['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" action="<?= BASE_PATH ?>teacher/content.php" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this content? This action cannot be undone.');">
                                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                <button type="submit" name="delete" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h2>No Content Found</h2>
                    <p>You haven't uploaded any educational content yet.</p>
                    <a href="<?= BASE_PATH ?>teacher/content.php?action=new" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Upload New Content
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
    .content-page {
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
    
    .content-form-container {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .form-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 2rem;
    }
    
    .file-info {
        font-size: 0.8rem;
        color: #6c757d;
        margin-top: 0.5rem;
    }
    
    .content-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .content-item {
        display: flex;
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        padding: 1.5rem;
    }
    
    .content-type-icon {
        font-size: 2rem;
        margin-right: 1.5rem;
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
    
    .content-details h3 {
        margin: 0 0 0.5rem;
    }
    
    .content-description {
        margin-bottom: 1rem;
        color: #333;
    }
    
    .content-meta {
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .dot {
        display: inline-block;
        margin: 0 0.25rem;
    }
    
    .content-actions {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        justify-content: center;
        margin-left: 1rem;
    }
    
    .inline-form {
        display: inline;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .content-item {
            flex-direction: column;
        }
        
        .content-type-icon {
            margin-right: 0;
            margin-bottom: 1rem;
        }
        
        .content-actions {
            margin-left: 0;
            margin-top: 1rem;
            flex-direction: row;
        }
    }
</style>

<?php include '../components/footer.php'; ?>