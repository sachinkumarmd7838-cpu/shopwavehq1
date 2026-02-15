<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

require_user_login();

$pdo = Database::pdo();
$userId = current_user_id();

$orderNumber = get_string('order_number', 40);
if ($orderNumber === '') {
    redirect('orders.php');
}

$stmt = $pdo->prepare(
    "SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
            p.method AS payment_method, p.status AS payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.user_id = ? AND o.order_number = ?
     LIMIT 1"
);
$stmt->execute([$userId, $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

user_header('Order Placed');
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body p-4">
        <div class="badge text-bg-success mb-2">Order placed</div>
        <h1 class="h4 mb-1">Thank you for shopping with <?php echo e(APP_NAME); ?></h1>
        <div class="text-muted mb-3">Your order has been created successfully.</div>

        <div class="row g-3">
          <div class="col-md-6">
            <div class="text-muted small">Order Number</div>
            <div class="fw-semibold"><?php echo e((string)$order['order_number']); ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Order Status</div>
            <div class="fw-semibold"><?php echo e((string)$order['status']); ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Payment</div>
            <div class="fw-semibold"><?php echo e((string)($order['payment_method'] ?? 'N/A')); ?> (<?php echo e((string)($order['payment_status'] ?? 'N/A')); ?>)</div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Total</div>
            <div class="fw-semibold">₹<?php echo e(number_format((float)$order['total_amount'], 2)); ?></div>
          </div>
        </div>

        <div class="d-flex gap-2 mt-4">
          <a class="btn btn-dark" href="orders.php">My Orders</a>
          <a class="btn btn-outline-dark" href="index.php">Continue shopping</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
