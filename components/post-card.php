<?php
/**

 * 
 * @param array $post 
 * @param bool $canAccessContent 
 */

$post = $post ?? [];
$id = $post['id'] ?? 0;
$title = $post['title'] ?? 'Untitled Post';
$description = $post['description'] ?? 'No description available';
$contentType = $post['content_type'] ?? 'pdf';
$filePath = $post['file_path'] ?? '';
$teacherId = $post['teacher_id'] ?? 0;
$teacherName = $post['teacher_name'] ?? 'Unknown Teacher';
$createdAt = $post['created_at'] ?? date('Y-m-d H:i:s');
$visibility = $post['visibility'] ?? 'public';
$canAccessContent = $canAccessContent ?? false;
?>

<div class="post-card">
    <div class="post-type <?= $contentType ?>">
        <?php if ($contentType === 'pdf'): ?>
            <i class="fas fa-file-pdf"></i>
        <?php elseif ($contentType === 'video'): ?>
            <i class="fas fa-file-video"></i>
        <?php else: ?>
            <i class="fas fa-file-alt"></i>
        <?php endif; ?>
    </div>
    
    <div class="post-content">
        <div class="post-meta">
            <span class="post-date"><?= formatDate($createdAt) ?></span>
            <span class="post-visibility">
                <?php if ($visibility === 'public'): ?>
                    <i class="fas fa-globe"></i> Public
                <?php else: ?>
                    <i class="fas fa-lock"></i> Subscribers Only
                <?php endif; ?>
            </span>
        </div>
        
        <h3 class="post-title"><?= htmlspecialchars($title) ?></h3>
        
        <p class="post-description"><?= nl2br(htmlspecialchars(substr($description, 0, 150))) ?><?= (strlen($description) > 150 ? '...' : '') ?></p>
        
        <div class="post-teacher">
            <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $teacherId ?>">
                By <?= htmlspecialchars($teacherName) ?>
            </a>
        </div>
        
        <div class="post-actions">
            <?php if ($visibility === 'public' || $canAccessContent): ?>
                <a href="<?= BASE_PATH ?>content.php?id=<?= $id ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-eye"></i> View Details
                </a>
                <a href="<?= BASE_PATH ?>download.php?id=<?= $id ?>" class="btn btn-outline btn-sm">
                    <i class="fas fa-download"></i> Download
                </a>
            <?php else: ?>
                <a href="<?= BASE_PATH ?>content.php?id=<?= $id ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-eye"></i> View Details
                </a>
                <a href="<?= BASE_PATH ?>student/subscribe.php?teacher_id=<?= $teacherId ?>" class="btn btn-success btn-sm">
                    <i class="fas fa-unlock"></i> Subscribe to Access
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>