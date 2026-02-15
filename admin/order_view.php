<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

$id = get_int('id');
if ($id <= 0) {
    http_response_code(404);
    exit('Not found');
}

$orderStmt = $pdo->prepare(
    "SELECT o.*, u.name AS user_name, u.email AS user_email,
            a.full_name, a.phone, a.line1, a.line2, a.city, a.state, a.postal_code, a.country,
            p.method AS payment_method, p.status AS payment_status, p.amount AS payment_amount
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     INNER JOIN addresses a ON a.id = o.address_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ?
     LIMIT 1"
);
$orderStmt->execute([$id]);
$order = $orderStmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Not found');
}

if (is_post()) {
    csrf_verify();

    $status = post_string('status', 20);
    $allowed = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled', 'Rejected', 'Return Pending', 'Refund Pending', 'Returned', 'Refunded'];
    if (!in_array($status, $allowed, true)) {
      set_flash('error', 'Invalid order status.');
      redirect(url_for('admin/order_view.php') . '?id=' . $id);
    }

    $reason = post_string('reason', 500);
    if (in_array($status, ['Rejected', 'Returned'], true) && $reason === '') {
        set_flash('error', 'Reason is required for rejected/returned orders.');
        redirect(url_for('admin/order_view.php') . '?id=' . $id);
    }

    try {
        $pdo->prepare('UPDATE orders SET status = ?, rejection_reason = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$status, $reason !== '' ? $reason : null, $id]);
    } catch (PDOException $e) {
        // Column might not exist; update without rejection_reason
        try {
            $pdo->prepare('UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$status, $id]);
        } catch (PDOException $e2) {
            // updated_at column might not exist either
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
        }
    }

    // Update payment status if provided
    $paymentStatus = post_string('payment_status', 20);
    $allowedPayment = ['Pending', 'Paid', 'Failed', 'Refunded'];
    if (in_array($paymentStatus, $allowedPayment, true)) {
        // Check if payment record exists
        $stmt = $pdo->prepare('SELECT id FROM payments WHERE order_id = ? LIMIT 1');
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        if ($payment) {
            $pdo->prepare('UPDATE payments SET status = ? WHERE order_id = ?')->execute([$paymentStatus, $id]);
        } else {
            // Create payment record if missing
            $pdo->prepare('INSERT INTO payments (order_id, method, status, amount, provider, provider_ref) VALUES (?, ?, ?, ?, ?, ?)')->execute([$id, $order['payment_method'] ?? 'COD', $paymentStatus, $order['total_amount'], null, null]);
        }
    }

    // If rejected or returned, send SMS to user
    if (in_array($status, ['Rejected', 'Returned'], true)) {
        $userPhone = $order['phone'];
        $message = sprintf(
            'Your order %s has been %s. Reason: %s. ShopWaveHQ',
            $order['order_number'],
            strtolower($status),
            $reason
        );
        // Use existing SMS notification function
        send_sms_notification($userPhone, $message);
    }

    set_flash('success', 'Order status updated.');
    redirect(url_for('admin/order_view.php') . '?id=' . $id);
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

admin_header('Order Details');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Order #<?php echo e((string)$order['order_number']); ?></h1>
    <div class="text-muted">Placed on <?php echo e((string)$order['created_at']); ?></div>
  </div>
  <a class="btn btn-outline-dark" href="<?php echo e(url_for('admin/orders.php')); ?>">Back</a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <h2 class="h6 mb-0">Items</h2>
          <div class="badge text-bg-dark">Total: ₹<?php echo e(number_format((float)$order['total_amount'], 2)); ?></div>
        </div>
        <div class="table-responsive mt-3">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>Product</th>
                <th class="text-end">Unit</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?php echo e((string)$it['product_name']); ?></td>
                  <td class="text-end">₹<?php echo e(number_format((float)$it['unit_price'], 2)); ?></td>
                  <td class="text-end"><?php echo e((string)$it['quantity']); ?></td>
                  <td class="text-end">₹<?php echo e(number_format((float)$it['line_total'], 2)); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="row mt-3">
          <div class="col-md-6">
            <div class="text-muted">Subtotal</div>
            <div class="fw-semibold">₹<?php echo e(number_format((float)$order['subtotal_amount'], 2)); ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted">Discount</div>
            <div class="fw-semibold">₹<?php echo e(number_format((float)$order['discount_amount'], 2)); ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Shipping Address</h2>
        <div class="mt-2">
          <div class="fw-semibold"><?php echo e((string)$order['full_name']); ?></div>
          <div class="text-muted"><?php echo e((string)$order['phone']); ?></div>
          <div><?php echo e((string)$order['line1']); ?></div>
          <?php if (!empty($order['line2'])): ?>
            <div><?php echo e((string)$order['line2']); ?></div>
          <?php endif; ?>
          <div><?php echo e((string)$order['city']); ?>, <?php echo e((string)$order['state']); ?> <?php echo e((string)$order['postal_code']); ?></div>
          <div><?php echo e((string)$order['country']); ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Customer</h2>
        <div class="mt-2">
          <div class="fw-semibold"><?php echo e((string)$order['user_name']); ?></div>
          <div class="text-muted"><?php echo e((string)$order['user_email']); ?></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Order & Payment Status</h2>
        <form method="post" action="<?php echo e(url_for('admin/order_view.php') . '?id=' . (string)$id); ?>" class="mt-2">
          <?php echo csrf_field(); ?>
          
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Order Status</label>
              <select class="form-select" name="status" id="statusSelect" required>
                <?php foreach (['Pending','Processing','Shipped','Delivered','Cancelled','Rejected','Return Pending','Refund Pending','Returned','Refunded'] as $st): ?>
                  <option value="<?php echo e($st); ?>" <?php echo ((string)$order['status'] === $st) ? 'selected' : ''; ?>><?php echo e($st); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="col-md-6">
              <label class="form-label">Payment Status</label>
              <select class="form-select" name="payment_status">
                <?php foreach (['Pending','Paid','Failed','Refunded'] as $ps): ?>
                  <option value="<?php echo e($ps); ?>" <?php echo ((string)($order['payment_status'] ?? '') === $ps) ? 'selected' : ''; ?>><?php echo e($ps); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          
          <div class="mt-3" id="reasonBox" style="display:none;">
            <label class="form-label">Reason</label>
            <textarea class="form-control" name="reason" rows="2" placeholder="Enter reason for rejection/return"><?php echo e((string)($order['rejection_reason'] ?? '')); ?></textarea>
          </div>
          
          <button class="btn btn-dark w-100 mt-3" type="submit">Update Order Status</button>
        </form>
        
        <div class="mt-3">
          <div><span class="text-muted">Method:</span> <span class="fw-semibold"><?php echo e((string)($order['payment_method'] ?? 'N/A')); ?></span></div>
          <div><span class="text-muted">Amount:</span> <span class="fw-semibold">₹<?php echo e(number_format((float)($order['payment_amount'] ?? 0), 2)); ?></span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('statusSelect').addEventListener('change', function () {
    const reasonBox = document.getElementById('reasonBox');
    if (['Rejected', 'Returned'].includes(this.value)) {
        reasonBox.style.display = 'block';
    } else {
        reasonBox.style.display = 'none';
    }
});
// Show on load if needed
window.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('statusSelect');
    const reasonBox = document.getElementById('reasonBox');
    if (['Rejected', 'Returned'].includes(sel.value)) {
        reasonBox.style.display = 'block';
    }
});
</script>

<?php
admin_footer();
