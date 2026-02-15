<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

require_user_login();

$pdo = Database::pdo();
$userId = current_user_id();

// Check if chat tables exist
$tablesExist = false;
try {
    $pdo->query("SELECT 1 FROM chat_conversations LIMIT 1");
    $tablesExist = true;
} catch (Exception $e) {
    $tablesExist = false;
}

if (!$tablesExist) {
    user_header('Chat Support');
    ?>
    <div class="container" style="max-width: 600px; margin-top: 100px;">
        <div class="card shadow-sm">
            <div class="card-body text-center p-5">
                <h3>💬 Chat Support</h3>
                <p class="text-muted mb-4">Chat system is being set up. Please try again in a few minutes.</p>
                <a href="index.php" class="btn btn-primary">Back to Home</a>
            </div>
        </div>
    </div>
    <?php
    user_footer();
    exit;
}

// Get user info
$userStmt = $pdo->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user) {
    redirect('index.php');
}

// Handle new message
if (is_post()) {
    csrf_verify();
    
    $message = post_string('message', 2000);
    $subject = post_string('subject', 200);
    
    if ($message !== '') {
        // Get or create conversation
        $convStmt = $pdo->prepare('SELECT id FROM chat_conversations WHERE user_id = ? AND status = "open" ORDER BY id DESC LIMIT 1');
        $convStmt->execute([$userId]);
        $conversation = $convStmt->fetch();
        
        if (!$conversation) {
            // Create new conversation
            $pdo->prepare('INSERT INTO chat_conversations (user_id, user_name, user_email, subject) VALUES (?, ?, ?, ?)')
                ->execute([$userId, $user['name'], $user['email'], $subject]);
            $conversationId = $pdo->lastInsertId();
        } else {
            $conversationId = $conversation['id'];
            // Update subject if provided
            if ($subject !== '') {
                $pdo->prepare('UPDATE chat_conversations SET subject = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
                    ->execute([$subject, $conversationId]);
            }
        }
        
        // Add message
        $pdo->prepare('INSERT INTO chat_messages (conversation_id, sender_type, sender_name, message) VALUES (?, ?, ?, ?)')
            ->execute([$conversationId, 'user', $user['name'], $message]);
        
        set_flash('success', 'Message sent successfully!');
    }
    
    redirect('chat.php');
}

// Get conversation
$convStmt = $pdo->prepare('SELECT * FROM chat_conversations WHERE user_id = ? AND status = "open" ORDER BY id DESC LIMIT 1');
$convStmt->execute([$userId]);
$conversation = $convStmt->fetch();

$messages = [];
if ($conversation) {
    $msgStmt = $pdo->prepare('SELECT * FROM chat_messages WHERE conversation_id = ? ORDER BY created_at ASC');
    $msgStmt->execute([$conversation['id']]);
    $messages = $msgStmt->fetchAll();
}

user_header('Chat Support');
?>

<style>
.chat-container {
    max-width: 800px;
    margin: 0 auto;
}
.chat-messages {
    height: 400px;
    overflow-y: auto;
    border: 1px solid #dee2e6;
    border-radius: 8px;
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
.online-indicator {
    display: inline-block;
    width: 10px;
    height: 10px;
    background: #28a745;
    border-radius: 50%;
    margin-left: 10px;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}
</style>

<div class="chat-container">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0">Customer Support</h5>
                    <small>Chat with our support team</small>
                </div>
                <div class="d-flex align-items-center">
                    <span class="online-indicator"></span>
                    <small>Online</small>
                </div>
            </div>
        </div>
        
        <div class="card-body">
            <?php if ($conversation && $conversation['subject']): ?>
                <div class="alert alert-info">
                    <strong>Subject:</strong> <?php echo e($conversation['subject']); ?>
                </div>
            <?php endif; ?>
            
            <div class="chat-messages mb-3">
                <?php if (empty($messages)): ?>
                    <div class="text-center text-muted mt-5">
                        <p>No messages yet. Start a conversation below!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="message <?php echo e($msg['sender_type']); ?>">
                            <div><?php echo nl2br(e($msg['message'])); ?></div>
                            <div class="message-time">
                                <?php echo e($msg['sender_name']); ?> • <?php echo e(date('M j, H:i', strtotime($msg['created_at']))); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <form method="post" action="chat.php">
                <?php echo csrf_field(); ?>
                
                <?php if (!$conversation): ?>
                    <div class="mb-3">
                        <label class="form-label">Subject (Optional)</label>
                        <input type="text" class="form-control" name="subject" placeholder="What's this about?" maxlength="200">
                    </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <label class="form-label">Message</label>
                    <textarea class="form-control" name="message" rows="3" placeholder="Type your message here..." required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send"></i> Send Message
                </button>
            </form>
        </div>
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

// Refresh messages every 30 seconds
setInterval(function() {
    location.reload();
}, 30000);
</script>

<?php
user_footer();
