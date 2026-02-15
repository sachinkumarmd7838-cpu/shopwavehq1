<?php
// Direct database connection
$host = 'localhost';
$dbname = 'shopwavehq';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Debug: Return Orders Status</h2>";
    
    // Check all orders with their statuses
    echo "<h3>All Orders:</h3>";
    $stmt = $pdo->query("SELECT id, order_number, status, created_at, updated_at FROM orders ORDER BY id DESC LIMIT 10");
    while ($row = $stmt->fetch()) {
        echo "<div>Order #{$row['order_number']} - Status: {$row['status']} - Created: {$row['created_at']} - Updated: {$row['updated_at']}</div>";
    }
    
    // Check specifically for return-related statuses
    echo "<h3>Return-Related Orders:</h3>";
    $stmt = $pdo->query("SELECT id, order_number, status, created_at, updated_at FROM orders WHERE status IN ('Return Pending', 'Refund Pending', 'Returned', 'Refunded') ORDER BY id DESC");
    $count = 0;
    while ($row = $stmt->fetch()) {
        $count++;
        echo "<div style='background: #f0f0f0; padding: 10px; margin: 5px 0;'>";
        echo "<strong>Order #{$row['order_number']}</strong><br>";
        echo "Status: {$row['status']}<br>";
        echo "Created: {$row['created_at']}<br>";
        echo "Updated: {$row['updated_at']}<br>";
        echo "</div>";
    }
    
    if ($count === 0) {
        echo "<div style='color: red; font-weight: bold;'>No return-related orders found!</div>";
    }
    
    // Check if any orders exist at all
    echo "<h3>Total Orders Count:</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $total = $stmt->fetch();
    echo "<div>Total orders in database: {$total['total']}</div>";
    
    // Check orders by status
    echo "<h3>Orders by Status:</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status ORDER BY count DESC");
    while ($row = $stmt->fetch()) {
        echo "<div>{$row['status']}: {$row['count']} orders</div>";
    }
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>Database Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
}
?>
