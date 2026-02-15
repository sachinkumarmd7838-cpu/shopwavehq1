<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $pdo = Database::pdo();
    
    // Check if column exists
    $stmt = $pdo->prepare("SHOW COLUMNS FROM orders LIKE 'rejection_reason'");
    $stmt->execute();
    $column = $stmt->fetch();
    
    if (!$column) {
        // Add the column
        $pdo->exec("ALTER TABLE orders ADD COLUMN rejection_reason TEXT NULL AFTER notes");
        echo "✅ rejection_reason column added successfully to orders table.";
    } else {
        echo "✅ rejection_reason column already exists in orders table.";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
