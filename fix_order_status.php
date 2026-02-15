<?php
// Direct database connection
$host = 'localhost';
$dbname = 'shopwavehq';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Fixing Order Statuses</h2>";
    
    // Fix orders with empty status - set them to 'Pending'
    $stmt = $pdo->prepare("UPDATE orders SET status = 'Pending' WHERE status = '' OR status IS NULL");
    $stmt->execute();
    $affected = $stmt->rowCount();
    
    echo "<div style='color: green; font-weight: bold;'>✅ Fixed {$affected} orders with empty status (set to 'Pending')</div>";
    
    // Show updated status
    echo "<h3>Updated Orders by Status:</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status ORDER BY count DESC");
    while ($row = $stmt->fetch()) {
        echo "<div>{$row['status']}: {$row['count']} orders</div>";
    }
    
    // Test return functionality by creating a test return
    echo "<h3>Creating Test Return Request:</h3>";
    
    // Get first order with 'Pending' or 'Delivered' status
    $stmt = $pdo->query("SELECT id, order_number, status FROM orders WHERE status IN ('Pending', 'Delivered') LIMIT 1");
    $order = $stmt->fetch();
    
    if ($order) {
        // Update to 'Delivered' first if it's 'Pending'
        if ($order['status'] === 'Pending') {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$order['id']]);
            echo "<div style='color: blue;'>Updated order #{$order['order_number']} to 'Delivered' status</div>";
        }
        
        // Now create a return request
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Return Pending', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$order['id']]);
        echo "<div style='color: green;'>✅ Created test return request for order #{$order['order_number']}</div>";
        
        // Verify the return was created
        $stmt = $pdo->query("SELECT id, order_number, status FROM orders WHERE status = 'Return Pending'");
        $returnOrder = $stmt->fetch();
        
        if ($returnOrder) {
            echo "<div style='color: green; font-weight: bold;'>✅ Return request verified: Order #{$returnOrder['order_number']} with status '{$returnOrder['status']}'</div>";
        }
    } else {
        echo "<div style='color: orange;'>No orders available to create test return</div>";
    }
    
    echo "<h3>Final Status Check:</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status ORDER BY count DESC");
    while ($row = $stmt->fetch()) {
        $status = $row['status'] ?: '(empty)';
        echo "<div>{$status}: {$row['count']} orders</div>";
    }
    
    echo "<p><a href='admin/returns.php'>Check Admin Returns Page</a> | <a href='user/orders.php'>Check User Orders Page</a></p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>Database Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
}
?>
