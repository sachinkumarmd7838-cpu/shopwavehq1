<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

// Check if chat tables exist
$tablesExist = false;
try {
    $pdo->query("SELECT 1 FROM chat_conversations LIMIT 1");
    $tablesExist = true;
} catch (Exception $e) {
    $tablesExist = false;
}

if (!$tablesExist) {
    admin_header('Chat Support');
    ?>
    <div class="container" style="max-width: 600px; margin-top: 100px;">
        <div class="card shadow-sm">
            <div class="card-body text-center p-5">
                <h3>💬 Chat Support</h3>
                <p class="text-muted mb-4">Chat system is not set up yet.</p>
                <p class="text-muted small">Please run the setup script to create the necessary database tables.</p>
                <a href="index.php" class="btn btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </div>
    <?php
    admin_footer();
    exit;
}

// Handle reply
if (is_post()) {
    csrf_verify();
    
    $conversationId = post_int('conversation_id');
    $message = post_string('message', 2000);
    
    if ($message !== '' && $conversationId > 0) {
        $pdo->prepare('INSERT INTO chat_messages (conversation_id, sender_type, sender_name, message) VALUES (?, ?, ?, ?)')
            ->execute([$conversationId, 'admin', 'Admin', $message]);
        
        // Update conversation timestamp
        $pdo->prepare('UPDATE chat_conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$conversationId]);
        
        set_flash('success', 'Reply sent successfully!');
    }
    
    redirect('chat.php?conv=' . $conversationId);
}

// Get selected conversation
$selectedConvId = get_int('conv');
$selectedConversation = null;
$messages = [];

if ($selectedConvId > 0) {
    $convStmt = $pdo->prepare('SELECT * FROM chat_conversations WHERE id = ? LIMIT 1');
    $convStmt->execute([$selectedConvId]);
    $selectedConversation = $convStmt->fetch();
    
    if ($selectedConversation) {
        $msgStmt = $pdo->prepare('SELECT * FROM chat_messages WHERE conversation_id = ? ORDER BY created_at ASC');
        $msgStmt->execute([$selectedConvId]);
        $messages = $msgStmt->fetchAll();
    }
}

// Get all conversations
$convStmt = $pdo->prepare(
    "SELECT c.*, 
            (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = c.id AND sender_type = 'user' AND created_at > COALESCE((SELECT MAX(created_at) FROM chat_messages WHERE conversation_id = c.id AND sender_type = 'admin'), '1970-01-01')) as unread_count
     FROM chat_conversations c 
     ORDER BY c.updated_at DESC"
);
$convStmt->execute();
$conversations = $convStmt->fetchAll();

admin_header('Chat Support');
?>

<style>
.chat-container {
    display: flex;
    gap: 20px;
    height: calc(100vh - 200px);
}
.conversation-list {
    flex: 0 0 350px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
}
.chat-window {
    flex: 1;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.conversation-item {
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
    cursor: pointer;
    transition: background 0.2s;
}
.conversation-item:hover {
    background: #f8f9fa;
}
.conversation-item.active {
    background: #e3f2fd;
    border-left: 4px solid #2196f3;
}
.conversation-item.unread {
    font-weight: bold;
}
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 15px;
    background: #f8f9fa;
}
.message {
    margin-bottom: 15px;
    padding: 10px 15px;
    border-radius: 18px;
    max-width: 70%;
    word-wrap: break-word;
}
.message.user {
    background: #007bff;
    color: white;
    margin-left: auto;
    text-align: right;
}
.message.admin {
    background: #e9ecef;
    color: #333;
}
.message-time {
    font-size: 0.75rem;
    opacity: 0.7;
    margin-top: 5px;
}
.chat-input {
    padding: 15px;
    border-top: 1px solid #dee2e6;
    background: white;
}
.unread-badge {
    background: #dc3545;
    color: white;
    border-radius: 10px;
    padding: 2px 8px;
    font-size: 0.75rem;
    margin-left: auto;
}
</style>

<div class="chat-container">
    <!-- Conversation List -->
    <div class="conversation-list">
        <div class="p-3 border-bottom bg-light">
            <h5 class="mb-0">Conversations</h5>
            <small class="text-muted"><?php echo count($conversations); ?> total</small>
        </div>
        <div style="overflow-y: auto; height: calc(100% - 70px);">
            <?php foreach ($conversations as $conv): ?>
                <div class="conversation-item <?php echo ($conv['id'] == $selectedConvId) ? 'active' : ''; ?> <?php echo ($conv['unread_count'] > 0) ? 'unread' : ''; ?>" 
                     onclick="location.href='chat.php?conv=<?php echo e((string)$conv['id']); ?>'">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?php echo e($conv['user_name']); ?></div>
                            <div class="text-muted small"><?php echo e($conv['user_email']); ?></div>
                            <?php if ($conv['subject']): ?>
                                <div class="small mt-1"><?php echo e($conv['subject']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small"><?php echo e(date('M j', strtotime($conv['updated_at']))); ?></div>
                            <?php if ($conv['unread_count'] > 0): ?>
                                <span class="unread-badge"><?php echo (string)$conv['unread_count']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($conversations)): ?>
                <div class="p-4 text-center text-muted">
                    No conversations yet
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Chat Window -->
    <div class="chat-window">
        <?php if ($selectedConversation): ?>
            <div class="p-3 border-bottom bg-light">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0"><?php echo e($selectedConversation['user_name']); ?></h5>
                        <small class="text-muted"><?php echo e($selectedConversation['user_email']); ?></small>
                        <?php if ($selectedConversation['subject']): ?>
                            <div class="small mt-1">Subject: <?php echo e($selectedConversation['subject']); ?></div>
                        <?php endif; ?>
                    </div>
                    <span class="badge <?php echo ($selectedConversation['status'] === 'open') ? 'bg-success' : 'bg-secondary'; ?>">
                        <?php echo e(ucfirst($selectedConversation['status'])); ?>
                    </span>
                </div>
            </div>
            
            <div class="chat-messages">
                <?php foreach ($messages as $msg): ?>
                    <div class="message <?php echo e($msg['sender_type']); ?>">
                        <div><?php echo nl2br(e($msg['message'])); ?></div>
                        <div class="message-time">
                            <?php echo e($msg['sender_name']); ?> • <?php echo e(date('M j, H:i', strtotime($msg['created_at']))); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="chat-input">
                <form method="post" action="chat.php?conv=<?php echo e((string)$selectedConvId); ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="conversation_id" value="<?php echo e((string)$selectedConvId); ?>">
                    <div class="input-group">
                        <textarea class="form-control" name="message" rows="2" placeholder="Type your reply..." required></textarea>
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-send"></i> Send
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                <div class="text-center">
                    <h4>Select a conversation</h4>
                    <p>Choose a conversation from the left to start chatting</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-scroll to bottom
window.addEventListener('load', function() {
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});

// Auto-refresh every 30 seconds
setInterval(function() {
    if (document.querySelector('.conversation-item.active')) {
        location.reload();
    }
}, 30000);
</script>

<?php
admin_footer();
