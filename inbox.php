<?php
require_once 'includes/config.php';

// Ensure user is logged in
$auth->requireLogin();

// Get current user
$user = $auth->getCurrentUser();
$userId = $user['id'];

// Get all conversations
$conversations = $db->select(
    "SELECT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id
            ELSE m.sender_id
        END as other_user_id,
        MAX(m.sent_at) as last_message_time
     FROM messages m
     WHERE m.sender_id = ? OR m.receiver_id = ?
     GROUP BY other_user_id
     ORDER BY last_message_time DESC",
    [$userId, $userId, $userId]
);

// Get user details for each conversation
$conversationsList = [];
if (!empty($conversations)) {
    foreach ($conversations as $conv) {
        $otherUserId = $conv['other_user_id'];
        
        // Get other user's info
        $otherUser = $db->selectOne(
            "SELECT u.id, u.username, u.role, u.profile_image
             FROM users u
             WHERE u.id = ?",
            [$otherUserId]
        );
        
        if ($otherUser) {
            // Get last message
            $lastMessage = $db->selectOne(
                "SELECT m.*, 
                        CASE WHEN m.sender_id = ? THEN 1 ELSE 0 END as is_sent_by_me
                 FROM messages m
                 WHERE (m.sender_id = ? AND m.receiver_id = ?)
                    OR (m.sender_id = ? AND m.receiver_id = ?)
                 ORDER BY m.sent_at DESC
                 LIMIT 1",
                [$userId, $userId, $otherUserId, $otherUserId, $userId]
            );
            
            // Get unread count
            $unreadCount = $db->selectOne(
                "SELECT COUNT(*) as count
                 FROM messages
                 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0",
                [$otherUserId, $userId]
            );
            
            $role = $otherUser['role'];
            $roleInfo = null;
            
            // Get role-specific info
            if ($role === 'teacher') {
                $roleInfo = $db->selectOne(
                    "SELECT t.*, 
                            (SELECT COUNT(*) FROM subscriptions WHERE student_id = ? AND teacher_id = t.id) as is_subscribed
                     FROM teachers t
                     WHERE t.user_id = ?",
                    [$user['role'] === 'student' ? $db->selectOne("SELECT id FROM students WHERE user_id = ?", [$userId])['id'] : 0, $otherUserId]
                );
            } else if ($role === 'student') {
                $roleInfo = $db->selectOne(
                    "SELECT s.*
                     FROM students s
                     WHERE s.user_id = ?",
                    [$otherUserId]
                );
            }
            
            $conversationsList[] = [
                'user' => $otherUser,
                'last_message' => $lastMessage,
                'unread_count' => $unreadCount['count'],
                'role_info' => $roleInfo
            ];
        }
    }
}

$pageTitle = "Inbox - " . APP_NAME;
include 'components/header.php';
?>

<div class="inbox-page">
    <div class="container">
        <div class="page-header">
            <h1>Inbox</h1>
        </div>
        
        <div class="inbox-container">
            <?php if (empty($conversationsList)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <p>Your inbox is empty.</p>
                    <p>Messages from your conversations will appear here.</p>
                </div>
            <?php else: ?>
                <div class="conversation-list">
                    <?php foreach ($conversationsList as $conv): ?>
                        <a href="<?= BASE_PATH ?>messages.php?user_id=<?= $conv['user']['id'] ?>" class="conversation-item <?= $conv['unread_count'] > 0 ? 'unread' : '' ?>">
                            <div class="conversation-avatar">
                                <?php if (!empty($conv['user']['profile_image'])): ?>
                                    <img src="<?= UPLOADS_PATH ?>profiles/<?= $conv['user']['profile_image'] ?>" alt="<?= htmlspecialchars($conv['user']['username']) ?>">
                                <?php else: ?>
                                    <div class="avatar-initial"><?= strtoupper(substr($conv['user']['username'], 0, 1)) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="conversation-content">
                                <div class="conversation-header">
                                    <h3 class="user-name"><?= htmlspecialchars($conv['user']['username']) ?></h3>
                                    <span class="message-time"><?= formatDate($conv['last_message']['sent_at']) ?></span>
                                </div>
                                <div class="conversation-body">
                                    <p class="message-preview">
                                        <?php if ($conv['last_message']['is_sent_by_me']): ?>
                                            <span class="sent-indicator">You:</span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars(substr($conv['last_message']['content'], 0, 60)) . (strlen($conv['last_message']['content']) > 60 ? '...' : '') ?>
                                    </p>
                                    <?php if ($conv['unread_count'] > 0): ?>
                                        <span class="unread-count"><?= $conv['unread_count'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .inbox-page {
        padding: 2rem 0;
    }
    
    .page-header {
        margin-bottom: 2rem;
    }
    
    .inbox-container {
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        overflow: hidden;
    }
    
    .conversation-list {
        display: flex;
        flex-direction: column;
    }
    
    .conversation-item {
        display: flex;
        padding: 1rem;
        border-bottom: 1px solid #e9ecef;
        color: inherit;
        text-decoration: none;
        transition: background-color 0.15s ease-in-out;
    }
    
    .conversation-item:hover {
        background-color: #f8f9fa;
        text-decoration: none;
    }
    
    .conversation-item.unread {
        background-color: #e6f7ff;
    }
    
    .conversation-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 1rem;
    }
    
    .conversation-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .avatar-initial {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #4a6bdf;
        color: white;
        font-size: 1.25rem;
        font-weight: bold;
    }
    
    .conversation-content {
        flex: 1;
        min-width: 0;
    }
    
    .conversation-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        margin-bottom: 0.25rem;
    }
    
    .user-name {
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
    }
    
    .message-time {
        font-size: 0.75rem;
        color: #6c757d;
    }
    
    .conversation-body {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .message-preview {
        margin: 0;
        font-size: 0.875rem;
        color: #6c757d;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        flex: 1;
        min-width: 0;
    }
    
    .sent-indicator {
        font-weight: 600;
        margin-right: 0.25rem;
    }
    
    .unread-count {
        min-width: 20px;
        height: 20px;
        border-radius: 10px;
        background-color: #4a6bdf;
        color: white;
        font-size: 0.75rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 0.375rem;
        margin-left: 0.5rem;
    }
    
    .empty-state {
        padding: 3rem;
        text-align: center;
        color: #6c757d;
    }
    
    .empty-state-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #dee2e6;
    }
</style>

<?php include 'components/footer.php'; ?>