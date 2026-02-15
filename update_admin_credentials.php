<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $pdo = Database::pdo();
    
    // Update admin email and password
    $email = 'sachinkumarmd7838@gmail.com';
    $password = 'Sachin@2006';
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if admin with new email exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        echo "<p style='color: blue;'>Admin account with this email already exists. Updating password...</p>";
        $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE email = ?");
        $stmt->execute([$passwordHash, $email]);
    } else {
        echo "<p style='color: blue;'>Creating new admin account with updated credentials...</p>";
        $stmt = $pdo->prepare("INSERT INTO admins (name, email, password_hash, role, is_active) VALUES (?, ?, ?, 'super_admin', 1)");
        $stmt->execute(['Sachin Kumar', $email, $passwordHash]);
    }
    
    // Remove old admin account if it exists
    $stmt = $pdo->prepare("DELETE FROM admins WHERE email = 'admin@example.com'");
    $stmt->execute();
    
    echo "<p style='color: green; font-weight: bold;'>✅ Admin credentials updated successfully!</p>";
    echo "<p>New Email: $email</p>";
    echo "<p>New Password: $password</p>";
    
    echo "<hr>";
    echo "<h2>Updated Admin Access:</h2>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Password:</strong> $password</p>";
    echo "<hr>";
    echo "<p><a href='admin/login.php'>🔐 Go to Admin Login</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
