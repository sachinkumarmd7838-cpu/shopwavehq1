<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

require_user_login();

$pdo = Database::pdo();
$userId = current_user_id();

// Handle return/cancel requests
if (is_post()) {
    csrf_verify();
    
    $action = post_string('action', 20);
    $orderId = post_int('id');
    $reason = post_string('reason', 500);
    
    if ($action === 'cancel' && $orderId > 0) {
        // Check if order can be cancelled (only Pending or Processing)
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        
        if ($order && in_array($order['status'], ['Pending', 'Processing'])) {
            // Try to update with rejection_reason first
            try {
                $pdo->prepare('UPDATE orders SET status = ?, rejection_reason = ? WHERE id = ? AND user_id = ?')
                    ->execute(['Cancelled', $reason, $orderId, $userId]);
            } catch (PDOException $e) {
                // If column doesn't exist, update without it
                if (strpos($e->getMessage(), 'rejection_reason') !== false) {
                    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND user_id = ?')
                        ->execute(['Cancelled', $orderId, $userId]);
                } else {
                    throw $e;
                }
            }
            set_flash('success', 'Order cancelled successfully.');
        } else {
            set_flash('error', 'Order cannot be cancelled at this stage.');
        }
        redirect('orders.php');
    }
    
    if ($action === 'return') {
        $orderId = post_int('id');
        $reason = post_string('reason', 500);
        
        // Check if order can be returned
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        
        if ($order && $order['status'] === 'Delivered') {
            // Update order status to Return Pending
            try {
                $pdo->prepare('UPDATE orders SET status = ?, rejection_reason = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
                    ->execute(['Return Pending', $reason, $orderId]);
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'rejection_reason') !== false) {
                    try {
                        $pdo->prepare('UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
                            ->execute(['Return Pending', $orderId]);
                    } catch (PDOException $e2) {
                        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')
                            ->execute(['Return Pending', $orderId]);
                    }
                } else {
                    throw $e;
                }
            }
            set_flash('success', 'Return request submitted successfully.');
        } else {
            set_flash('error', 'Order cannot be returned at this stage.');
        }
        redirect('orders.php');
    }
}

$stmt = $pdo->prepare(
    "SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at, o.updated_at,
            p.method AS payment_method, p.status AS payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.id DESC"
);
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

user_header('My Orders');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">My Orders</h1>
    <div class="text-muted">Track your order status and payment status.</div>
  </div>
  <a class="btn btn-outline-dark" href="index.php">Continue shopping</a>
</div>

<?php $flash = get_flash('success'); if ($flash): ?>
  <div class="alert alert-success"><?php echo e($flash); ?></div>
<?php endif; ?>
<?php $flash = get_flash('error'); if ($flash): ?>
  <div class="alert alert-danger"><?php echo e($flash); ?></div>
<?php endif; ?>

<div class="card shadow-sm" style="border-radius:16px;">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Order</th>
            <th>Status</th>
            <th>Payment</th>
            <th class="text-end">Total</th>
            <th>Placed</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <?php
              $badge = 'text-bg-secondary';
              if ($o['status'] === 'Pending') $badge = 'text-bg-warning';
              if ($o['status'] === 'Processing') $badge = 'text-bg-info';
              if ($o['status'] === 'Shipped') $badge = 'text-bg-primary';
              if ($o['status'] === 'Delivered') $badge = 'text-bg-success';
              if ($o['status'] === 'Cancelled') $badge = 'text-bg-danger';
              if ($o['status'] === 'Rejected') $badge = 'text-bg-danger';
              if ($o['status'] === 'Returned') $badge = 'text-bg-warning';
              if ($o['status'] === 'Return Pending') $badge = 'text-bg-warning';
              if ($o['status'] === 'Refund Pending') $badge = 'text-bg-info';
              if ($o['status'] === 'Refunded') $badge = 'text-bg-success';

              $pStatus = (string)($o['payment_status'] ?? '');
              $pBadge = 'text-bg-secondary';
              if ($pStatus === 'Paid') $pBadge = 'text-bg-success';
              if ($pStatus === 'Pending') $pBadge = 'text-bg-warning';
              if ($pStatus === 'Failed') $pBadge = 'text-bg-danger';
              if ($pStatus === 'Refunded') $pBadge = 'text-bg-info';
              
              // Calculate days since delivery for return window
              $daysSinceDelivery = 0;
              $returnWindow = '';
              if ($o['status'] === 'Delivered') {
                  // Order is delivered - calculate days for return eligibility
                  $deliveryDate = isset($o['updated_at']) && $o['updated_at'] ? $o['updated_at'] : $o['created_at'];
                  $deliveryDate = new DateTime($deliveryDate);
                  $today = new DateTime();
                  $daysSinceDelivery = $today->diff($deliveryDate)->days;
              } elseif (in_array($o['status'], ['Pending', 'Processing', 'Shipped'])) {
                  // Order is being processed - show estimated delivery
                  $returnWindow = " (Delivered in 7 days)";
              }
            ?>
            <tr>
              <td>
                <div class="fw-semibold"><?php echo e((string)$o['order_number']); ?></div>
                <div class="text-muted small">Method: <?php echo e((string)($o['payment_method'] ?? 'N/A')); ?></div>
              </td>
              <td>
                <span class="badge <?php echo e($badge); ?>"><?php echo e((string)$o['status']); ?><?php echo e($returnWindow); ?></span>
              </td>
              <td>
                <span class="badge <?php echo e($pBadge); ?>"><?php echo e($pStatus !== '' ? $pStatus : 'N/A'); ?></span>
              </td>
              <td class="text-end fw-semibold">₹<?php echo e(number_format((float)$o['total_amount'], 2)); ?></td>
              <td><?php echo e((string)$o['created_at']); ?></td>
              <td class="text-end">
                <?php if ($o['status'] === 'Pending' || $o['status'] === 'Processing'): ?>
                  <button class="btn btn-sm btn-outline-danger" onclick="showCancelModal(<?php echo e((string)$o['id']); ?>, '<?php echo e((string)$o['order_number']); ?>')">Cancel</button>
                <?php elseif ($o['status'] === 'Delivered'): ?>
                  <?php if ($daysSinceDelivery <= 7): ?>
                    <button class="btn btn-sm btn-outline-warning" onclick="showReturnModal(<?php echo e((string)$o['id']); ?>, '<?php echo e((string)$o['order_number']); ?>')">Return</button>
                  <?php else: ?>
                    <span class="text-muted small">Return expired</span>
                  <?php endif; ?>
                <?php elseif (in_array($o['status'], ['Return Pending', 'Refund Pending'])): ?>
                  <span class="badge bg-warning">Processing</span>
                <?php elseif ($o['status'] === 'Refunded'): ?>
                  <span class="badge bg-success">Refunded</span>
                <?php else: ?>
                  <span class="text-muted small">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($orders)): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">No orders yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Cancel Order</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="cancel">
        <input type="hidden" name="id" id="cancelOrderId">
        <div class="modal-body">
          <p>Are you sure you want to cancel order <strong id="cancelOrderNumber"></strong>?</p>
          <div class="mb-3">
            <label class="form-label">Reason for cancellation</label>
            <textarea class="form-control" name="reason" rows="3" required placeholder="Please provide a reason..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No, Keep Order</button>
          <button type="submit" class="btn btn-danger">Yes, Cancel Order</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Return Order Modal -->
<div class="modal fade" id="returnModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Return Order</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="return">
        <input type="hidden" name="id" id="returnOrderId">
        <div class="modal-body">
          <p>Request return for order <strong id="returnOrderNumber"></strong>?</p>
          <div class="mb-3">
            <label class="form-label">Reason for return</label>
            <textarea class="form-control" name="reason" rows="3" required placeholder="Please describe the issue..."></textarea>
          </div>
          <div class="alert alert-info">
            <small><strong>Return Policy:</strong> You can return within 7 days of delivery. Refund will be processed after item is received and inspected.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning">Submit Return Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function showCancelModal(id, orderNumber) {
    document.getElementById('cancelOrderId').value = id;
    document.getElementById('cancelOrderNumber').textContent = orderNumber;
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}

function showReturnModal(id, orderNumber) {
    document.getElementById('returnOrderId').value = id;
    document.getElementById('returnOrderNumber').textContent = orderNumber;
    new bootstrap.Modal(document.getElementById('returnModal')).show();
}
</script>

<?php
user_footer();
