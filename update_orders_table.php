<!DOCTYPE html>
<html>
<head>
    <title>Add Updated At Column</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; }
    </style>
</head>
<body>
    <h1>Database Update - Add Updated At Column</h1>
    
    <?php
    require_once __DIR__ . '/includes/bootstrap.php';
    
    try {
        $pdo = Database::pdo();
        echo "<p class='info'>Connecting to database...</p>";
        
        // Check current columns
        $stmt = $pdo->query("SHOW COLUMNS FROM orders");
        $columns = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $row['Field'];
        }
        
        echo "<h3>Current columns in orders table:</h3>";
        echo "<pre>" . implode(", ", $columns) . "</pre>";
        
        // Check if updated_at exists
        if (!in_array('updated_at', $columns)) {
            echo "<p class='info'>Adding updated_at column...</p>";
            $pdo->exec("ALTER TABLE orders ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
            echo "<p class='success'>✅ updated_at column added successfully!</p>";
        } else {
            echo "<p class='success'>✅ updated_at column already exists!</p>";
        }
        
        // Check if rejection_reason exists
        if (!in_array('rejection_reason', $columns)) {
            echo "<p class='info'>Adding rejection_reason column...</p>";
            $pdo->exec("ALTER TABLE orders ADD COLUMN rejection_reason TEXT NULL AFTER notes");
            echo "<p class='success'>✅ rejection_reason column added successfully!</p>";
        } else {
            echo "<p class='success'>✅ rejection_reason column already exists!</p>";
        }
        
        // Verify the update
        $stmt = $pdo->query("SHOW COLUMNS FROM orders");
        $newColumns = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $newColumns[] = $row['Field'];
        }
        
        echo "<h3>Updated columns in orders table:</h3>";
        echo "<pre>" . implode(", ", $newColumns) . "</pre>";
        
        echo "<p class='success'><strong>Database is now up to date!</strong></p>";
        echo "<p><a href='admin/returns.php'>Go to Admin Returns</a> | <a href='user/orders.php'>Go to User Orders</a></p>";
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    ?>
    
    <hr>
    <p><strong>Note:</strong> This script adds the missing columns for proper return tracking and status updates.</p>
</body>
</html>
