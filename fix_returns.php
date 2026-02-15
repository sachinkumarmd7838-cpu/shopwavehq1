<?php
$host = 'localhost';
$dbname = 'shopwavehq';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>FIXING RETURN SYSTEM</h2>";
    
    // Fix empty statuses
    $stmt = $pdo->prepare("UPDATE orders SET status = 'Pending' WHERE status = '' OR status IS NULL");
    $stmt->execute();
    $fixed = $stmt->rowCount();
    echo "<div>Fixed {$fixed} empty statuses</div>";
    
    // Get orders and create return data
    $stmt = $pdo->query("SELECT id, order_number FROM orders ORDER BY id DESC LIMIT 3");
    $orders = $stmt->fetchAll();
    
    if (isset($orders[0])) {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered', updated_at = DATE_SUB(NOW(), INTERVAL 3 DAY) WHERE id = ?");
        $stmt->execute([$orders[0]['id']]);
        echo "<div>Order {$orders[0]['order_number']} set to Delivered</div>";
    }
    
    if (isset($orders[1])) {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Return Pending', updated_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id = ?");
        $stmt->execute([$orders[1]['id']]);
        echo "<div>Order {$orders[1]['order_number']} set to Return Pending</div>";
    }
    
    if (isset($orders[2])) {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Refund Pending', updated_at = DATE_SUB(NOW(), INTERVAL 2 DAY) WHERE id = ?");
        $stmt->execute([$orders[2]['id']]);
        echo "<div>Order {$orders[2]['order_number']} set to Refund Pending</div>";
    }
    
    // Check return orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE status IN ('Return Pending', 'Refund Pending', 'Returned', 'Refunded')");
    $stmt->execute();
    $count = $stmt->fetch();
    
    echo "<h3>RESULT: {$count['count']} return orders found</h3>";
    echo "<a href='admin/returns.php'>Test Admin Returns</a> | <a href='user/orders.php'>Test User Orders</a>";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
