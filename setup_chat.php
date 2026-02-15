<!DOCTYPE html>
<html>
<head>
    <title>Setup Chat Tables</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; }
    </style>
</head>
<body>
    <h1>Setup Chat Support System</h1>
    
    <?php
    require_once __DIR__ . '/includes/bootstrap.php';
    
    try {
        $pdo = Database::pdo();
        echo "<p class='info'>Setting up chat support system...</p>";
        
        // Create chat_conversations table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS chat_conversations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                user_name VARCHAR(120) NOT NULL,
                user_email VARCHAR(120) NOT NULL,
                subject VARCHAR(200) DEFAULT NULL,
                status ENUM('open', 'closed') DEFAULT 'open',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_status (status)
            )
        ");
        echo "<p class='success'>✅ chat_conversations table created/verified</p>";
        
        // Create chat_messages table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS chat_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                conversation_id INT NOT NULL,
                sender_type ENUM('user', 'admin') NOT NULL,
                sender_name VARCHAR(120) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_conversation_id (conversation_id),
                INDEX idx_created_at (created_at),
                FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE
            )
        ");
        echo "<p class='success'>✅ chat_messages table created/verified</p>";
        
        // Verify tables
        $tables = $pdo->query("SHOW TABLES LIKE 'chat_%'")->fetchAll(PDO::FETCH_COLUMN);
        echo "<h3>Created Tables:</h3>";
        echo "<pre>" . implode("\n", $tables) . "</pre>";
        
        echo "<p class='success'><strong>Chat support system is ready!</strong></p>";
        echo "<p><a href='user/chat.php'>Test User Chat</a> | <a href='admin/chat.php'>Admin Chat Panel</a></p>";
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    ?>
    
    <hr>
    <h3>Features Added:</h3>
    <ul>
        <li>✅ Combined order status update form (single button)</li>
        <li>✅ Real-time chat system for users</li>
        <li>✅ Admin chat panel with conversation list</li>
        <li>✅ Unread message indicators</li>
        <li>✅ Chat support link in footer</li>
        <li>✅ Auto-refresh every 30 seconds</li>
    </ul>
</body>
</html>
