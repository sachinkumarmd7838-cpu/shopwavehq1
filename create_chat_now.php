<?php
// Direct database connection
$host = 'localhost';
$dbname = 'shopwavehq';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Creating Chat Tables...</h2>";
    
    // Create chat_conversations table
    $sql1 = "CREATE TABLE IF NOT EXISTS chat_conversations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_name VARCHAR(120) NOT NULL,
        user_email VARCHAR(120) NOT NULL,
        subject VARCHAR(200) DEFAULT NULL,
        status ENUM('open', 'closed') DEFAULT 'open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql1);
    echo "✅ chat_conversations table created<br>";
    
    // Create chat_messages table
    $sql2 = "CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        conversation_id INT NOT NULL,
        sender_type ENUM('user', 'admin') NOT NULL,
        sender_name VARCHAR(120) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql2);
    echo "✅ chat_messages table created<br>";
    
    // Add indexes
    $pdo->exec("ALTER TABLE chat_conversations ADD INDEX IF NOT EXISTS idx_user_id (user_id)");
    $pdo->exec("ALTER TABLE chat_conversations ADD INDEX IF NOT EXISTS idx_status (status)");
    $pdo->exec("ALTER TABLE chat_messages ADD INDEX IF NOT EXISTS idx_conversation_id (conversation_id)");
    $pdo->exec("ALTER TABLE chat_messages ADD INDEX IF NOT EXISTS idx_created_at (created_at)");
    echo "✅ Indexes added<br>";
    
    echo "<h3 style='color: green;'>✅ Chat system is now ready!</h3>";
    echo "<p><a href='user/chat.php'>Test User Chat</a> | <a href='admin/chat.php'>Admin Chat Panel</a></p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
}
?>
