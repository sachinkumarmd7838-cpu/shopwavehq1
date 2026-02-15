<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $pdo = Database::pdo();
    
    // Show all columns in orders table
    $stmt = $pdo->query("DESCRIBE orders");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Orders Table Structure:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Check if rejection_reason exists
    $hasColumn = false;
    foreach ($columns as $col) {
        if ($col['Field'] === 'rejection_reason') {
            $hasColumn = true;
            break;
        }
    }
    
    if (!$hasColumn) {
        echo "<br><h3>Adding rejection_reason column...</h3>";
        $pdo->exec("ALTER TABLE orders ADD COLUMN rejection_reason TEXT NULL AFTER notes");
        echo "✅ Column added successfully!";
    } else {
        echo "<br><h3>✅ rejection_reason column already exists!</h3>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
