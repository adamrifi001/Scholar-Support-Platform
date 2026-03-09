<?php
/**

 * 
 * @param array $message 
 * @param int $currentUserId 
 */

$message = $message ?? [];
$messageId = $message['id'] ?? 0;
$senderId = $message['sender_id'] ?? 0;
$content = $message['content'] ?? '';
$sentAt = $message['sent_at'] ?? date('Y-m-d H:i:s');
$isRead = $message['is_read'] ?? false;
$currentUserId = $currentUserId ?? 0;
$isSent = $senderId === $currentUserId;
?>

<div class="message-bubble <?= $isSent ? 'sent' : 'received' ?>">
    <div class="message-content">
        <?= nl2br(htmlspecialchars($content)) ?>
    </div>
    <div class="message-meta">
        <span class="message-time"><?= date('h:i A', strtotime($sentAt)) ?></span>
        <?php if ($isSent): ?>
            <span class="message-status">
                <?php if ($isRead): ?>
                    <i class="fas fa-check-double"></i>
                <?php else: ?>
                    <i class="fas fa-check"></i>
                <?php endif; ?>
            </span>
        <?php endif; ?>
    </div>
</div>