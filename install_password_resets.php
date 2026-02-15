<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pdo = Database::pdo();

// User password resets table
$pdo->exec("
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) NOT NULL,
    token VARCHAR(64) NOT NULL,
    otp VARCHAR(6) NOT NULL,
    otp_expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token),
    INDEX idx_otp_expires (otp, otp_expires_at)
)");

// Admin password resets table
$pdo->exec("
CREATE TABLE IF NOT EXISTS admin_password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) NOT NULL,
    token VARCHAR(64) NOT NULL,
    otp VARCHAR(6) NOT NULL,
    otp_expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token),
    INDEX idx_otp_expires (otp, otp_expires_at)
)");

echo "Password reset tables created successfully.";
?>
