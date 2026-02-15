<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $pdo = Database::pdo();
    
    // Create admin account with proper password hash
    $email = 'admin@example.com';
    $password = 'admin123';
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        echo "<p style='color: blue;'>Admin account already exists. Updating password...</p>";
        $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE email = ?");
        $stmt->execute([$passwordHash, $email]);
    } else {
        echo "<p style='color: blue;'>Creating new admin account...</p>";
        $stmt = $pdo->prepare("INSERT INTO admins (name, email, password_hash, role, is_active) VALUES (?, ?, ?, 'super_admin', 1)");
        $stmt->execute(['ShopWaveHQ Admin', $email, $passwordHash]);
    }
    
    echo "<p style='color: green; font-weight: bold;'>✅ Admin account created/updated successfully!</p>";
    echo "<p>Email: $email</p>";
    echo "<p>Password: $password</p>";
    
    // Create a test user account
    $userEmail = 'user@example.com';
    $userPassword = 'user123';
    $userPasswordHash = password_hash($userPassword, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$userEmail]);
    
    if (!$stmt->fetch()) {
        echo "<p style='color: blue;'>Creating test user account...</p>";
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, is_blocked) VALUES (?, ?, ?, ?, 0)");
        $stmt->execute(['Test User', $userEmail, '9876543210', $userPasswordHash]);
        
        $userId = $pdo->lastInsertId();
        
        // Add address for the user
        $stmt = $pdo->prepare("INSERT INTO addresses (user_id, label, full_name, phone, line1, line2, city, state, postal_code, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, 'Home', 'Test User', '9876543210', '123 Main Street', 'Apt 4B', 'Mumbai', 'Maharashtra', '400001', 'India']);
        
        echo "<p style='color: green;'>✅ Test user account created!</p>";
        echo "<p>Email: $userEmail</p>";
        echo "<p>Password: $userPassword</p>";
    }
    
    echo "<hr>";
    echo "<h2>Accounts Ready:</h2>";
    echo "<p><strong>Admin:</strong> $email / $password</p>";
    echo "<p><strong>User:</strong> $userEmail / $userPassword</p>";
    echo "<hr>";
    echo "<p><a href='admin/login.php'>🔐 Go to Admin Login</a></p>";
    echo "<p><a href='user/login.php'>👤 Go to User Login</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
