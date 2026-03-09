<?php
/**
 * 
 * @param string $message 
 * @param string $icon 
 * @param string $actionUrl 
 * @param string $actionText 
 */

$message = $message ?? 'No content available.';
$icon = $icon ?? 'fas fa-folder-open';
$actionUrl = $actionUrl ?? '';
$actionText = $actionText ?? '';
?>

<div class="empty-state">
    <div class="empty-state-icon">
        <i class="<?= $icon ?>"></i>
    </div>
    <h2>Nothing to display</h2>
    <p><?= $message ?></p>
    
    <?php if ($actionUrl && $actionText): ?>
        <div class="empty-state-action">
            <a href="<?= $actionUrl ?>" class="btn btn-primary">
                <?= $actionText ?>
            </a>
        </div>
    <?php endif; ?>
</div>