<?php
require_once 'includes/config.php';

// Ensure user is logged in
$auth->requireLogin();

// Get current user
$user = $auth->getCurrentUser();

// Get conversation partner ID from URL
$partnerId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// If no partner ID is specified, redirect to inbox
if ($partnerId === 0) {
    redirect('inbox.php');
}

// Get conversation partner details
$partner = $db->selectOne(
    "SELECT * FROM users WHERE id = ?",
    [$partnerId]
);

if (!$partner) {
    setFlashMessage('danger', 'User not found.');
    redirect('inbox.php');
}

// Check if there's a conversation between the users
$conversation = $db->select(
    "SELECT m.*, 
            sender.username as sender_name, 
            receiver.username as receiver_name
     FROM messages m
     JOIN users sender ON m.sender_id = sender.id
     JOIN users receiver ON m.receiver_id = receiver.id
     WHERE (m.sender_id = ? AND m.receiver_id = ?)
        OR (m.sender_id = ? AND m.receiver_id = ?)
     ORDER BY m.sent_at ASC",
    [$user['id'], $partnerId, $partnerId, $user['id']]
);

// Mark unread messages as read
$db->query(
    "UPDATE messages 
     SET is_read = 1 
     WHERE sender_id = ? AND receiver_id = ? AND is_read = 0",
    [$partnerId, $user['id']]
);

// Handle new message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $messageText = trim($_POST['message']);
    
    if (!empty($messageText)) {
        // Insert new message
        $db->query(
            "INSERT INTO messages (sender_id, receiver_id, content, is_read, sent_at) 
             VALUES (?, ?, ?, 0, NOW())",
            [$user['id'], $partnerId, $messageText]
        );
        
        // Redirect to avoid form resubmission
        redirect("messages.php?user_id=$partnerId");
    }
}

$pageTitle = "Conversation with " . htmlspecialchars($partner['username']);
include 'components/header.php';
?>

<div class="messages-page">
    <div class="container">
        <div class="page-header">
            <h1>Messages</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>inbox.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Inbox
                </a>
            </div>
        </div>
        
        <div class="messages-container">
            <div class="conversation-sidebar">
                <div class="conversation-header">
                    <div class="partner-avatar">
                        <?php if (!empty($partner['profile_image'])): ?>
                            <img src="<?= UPLOADS_PATH . 'profiles/' . $partner['profile_image'] ?>" alt="<?= htmlspecialchars($partner['username']) ?>">
                        <?php else: ?>
                            <div class="profile-initial"><?= strtoupper(substr($partner['username'], 0, 1)) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="partner-info">
                        <h2><?= htmlspecialchars($partner['username']) ?></h2>
                        <p class="partner-role"><?= ucfirst($partner['role']) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="conversation-main">
                <div class="messages-list" id="messages-list">
                    <?php if (empty($conversation)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-comments"></i>
                            </div>
                            <p>No messages yet. Start the conversation!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversation as $message): ?>
                            <div class="message <?= $message['sender_id'] === $user['id'] ? 'sent' : 'received' ?>">
                                <div class="message-content">
                                    <div class="message-text">
                                        <?= nl2br(htmlspecialchars($message['content'])) ?>
                                    </div>
                                    <div class="message-time">
                                        <?= formatDate($message['sent_at']) ?>
                                        <?php if ($message['sender_id'] === $user['id']): ?>
                                            <?php if ($message['is_read']): ?>
                                                <span class="read-status">
                                                    <i class="fas fa-check-double"></i>
                                                </span>
                                            <?php else: ?>
                                                <span class="read-status">
                                                    <i class="fas fa-check"></i>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="message-form">
                    <form method="POST" action="">
                        <div class="form-group">
                            <textarea name="message" placeholder="Type your message..." class="form-control" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styles remain the same as in the previous version */
    .messages-page {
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
    
    .messages-container {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 1.5rem;
        background-color: white;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        overflow: hidden;
    }
    
    .conversation-sidebar {
        border-right: 1px solid #eee;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
    }
    
    .conversation-header {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #eee;
        margin-bottom: 1.5rem;
    }
    
    .partner-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        overflow: hidden;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .partner-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .profile-initial {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #4a6bdf;
        color: white;
        font-size: 3rem;
        font-weight: bold;
    }
    
    .partner-info {
        text-align: center;
    }
    
    .partner-info h2 {
        margin: 0 0 0.25rem;
        font-size: 1.5rem;
    }
    
    .partner-role {
        color: #6c757d;
        margin-bottom: 0.5rem;
    }
    
    .conversation-main {
        display: flex;
        flex-direction: column;
        height: 600px;
    }
    
    .messages-list {
        flex: 1;
        overflow-y: auto;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .message {
        display: flex;
        max-width: 70%;
    }
    
    .message.sent {
        align-self: flex-end;
    }
    
    .message.received {
        align-self: flex-start;
    }
    
    .message-content {
        background-color: #f8f9fa;
        padding: 0.75rem;
        border-radius: 0.5rem;
    }
    
    .message.sent .message-content {
        background-color: #4a6bdf;
        color: white;
    }
    
    .message-text {
        margin-bottom: 0.25rem;
    }
    
    .message-time {
        font-size: 0.75rem;
        color: #6c757d;
        text-align: right;
    }
    
    .message.sent .message-time {
        color: rgba(255, 255, 255, 0.8);
    }
    
    .read-status {
        margin-left: 0.25rem;
    }
    
    .message-form {
        padding: 1rem;
        border-top: 1px solid #eee;
    }
    
    .message-form form {
        display: flex;
        gap: 0.5rem;
    }
    
    .message-form .form-group {
        flex: 1;
    }
    
    .message-form textarea {
        resize: none;
        height: 60px;
    }
    
    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #6c757d;
    }
    
    .empty-state-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #dee2e6;
    }
    
    @media (max-width: 768px) {
        .messages-container {
            grid-template-columns: 1fr;
        }
        
        .conversation-sidebar {
            border-right: none;
            border-bottom: 1px solid #eee;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll to bottom of messages list
        const messagesList = document.getElementById('messages-list');
        messagesList.scrollTop = messagesList.scrollHeight;
        
        // Focus textarea
        document.querySelector('.message-form textarea').focus();
    });
</script>

<?php include 'components/footer.php'; ?>