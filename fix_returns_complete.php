<?php
// Direct database connection
$host = 'localhost';
$dbname = 'shopwavehq';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Current Order Status Check</h2>";
    
    // Check all orders
    echo "<h3>All Orders:</h3>";
    $stmt = $pdo->query("SELECT id, order_number, status, created_at, updated_at FROM orders ORDER BY id DESC");
    while ($row = $stmt->fetch()) {
        $status = $row['status'] ?: '(EMPTY)';
        echo "<div>Order #{$row['order_number']} - Status: '{$status}' - Created: {$row['created_at']}</div>";
    }
    
    // Fix all empty statuses
    echo "<h3>Fixing Empty Statuses:</h3>";
    $stmt = $pdo->prepare("UPDATE orders SET status = 'Pending' WHERE status = '' OR status IS NULL");
    $stmt->execute();
    $affected = $stmt->rowCount();
    echo "<div style='color: green;'>✅ Fixed {$affected} orders with empty status</div>";
    
    // Create multiple test returns
    echo "<h3>Creating Test Return Requests:</h3>";
    
    // Get orders and update them to different statuses
    $stmt = $pdo->query("SELECT id, order_number FROM orders LIMIT 3");
    $orders = $stmt->fetchAll();
    
    if (count($orders) > 0) {
        // First order - Return Pending
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Return Pending', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$orders[0]['id']]);
        echo "<div style='color: blue;'>✅ Order #{$orders[0]['order_number']} set to 'Return Pending'</div>";
    }
    
    if (count($orders) > 1) {
        // Second order - Refund Pending
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Refund Pending', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$orders[1]['id']]);
        echo "<div style='color: orange;'>✅ Order #{$orders[1]['order_number']} set to 'Refund Pending'</div>";
    }
    
    if (count($orders) > 2) {
        // Third order - Delivered (so user can return it)
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$orders[2]['id']]);
        echo "<div style='color: green;'>✅ Order #{$orders[2]['order_number']} set to 'Delivered' (ready for return)</div>";
    }
    
    // Show final status
    echo "<h3>Final Status Distribution:</h3>";
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status ORDER BY count DESC");
    while ($row = $stmt->fetch()) {
        echo "<div style='padding: 5px; background: #f0f0f0; margin: 2px 0;'>";
        echo "<strong>{$row['status']}</strong>: {$row['count']} orders";
        echo "</div>";
    }
    
    // Check admin returns query
    echo "<h3>Testing Admin Returns Query:</h3>";
    $stmt = $pdo->prepare(
        "SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
                u.name, u.email, u.phone,
                DATEDIFF(CURDATE(), COALESCE(o.updated_at, o.created_at)) as days_since_return
         FROM orders o
         LEFT JOIN users u ON u.id = o.user_id
         WHERE o.status IN ('Return Pending', 'Refund Pending', 'Returned', 'Refunded')
         ORDER BY o.id DESC"
    );
    $stmt->execute();
    $returnOrders = $stmt->fetchAll();
    
    echo "<div style='color: blue;'>Found " . count($returnOrders) . " return-related orders</div>";
    foreach ($returnOrders as $order) {
        echo "<div style='background: #e8f4fd; padding: 8px; margin: 5px 0;'>";
        echo "Order #{$order['order_number']} - Status: {$order['status']} - Customer: {$order['name']}";
        echo "</div>";
    }
    
    echo "<hr>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ul>";
    echo "<li><a href='admin/returns.php' target='_blank'>Check Admin Returns Page</a></li>";
    echo "<li><a href='user/orders.php' target='_blank'>Check User Orders Page</a></li>";
    echo "<li>Try returning a 'Delivered' order from user side</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>Database Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
}
?>
