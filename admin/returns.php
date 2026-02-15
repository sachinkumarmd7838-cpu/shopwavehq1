<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

// Handle status updates
if (is_post()) {
    csrf_verify();
    
    $action = post_string('action', 20);
    $orderId = post_int('id');
    
    if ($action === 'update_status' && $orderId > 0) {
        $newStatus = post_string('new_status', 20);
        $allowedStatuses = ['Delivered', 'Processing', 'Shipped', 'Returned', 'Refunded', 'Return Pending', 'Refund Pending'];
        
        if (in_array($newStatus, $allowedStatuses)) {
            try {
                $pdo->prepare('UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
                    ->execute([$newStatus, $orderId]);
                
                // Update payment status if refund
                if ($newStatus === 'Refunded') {
                    $pdo->prepare('UPDATE payments SET status = ? WHERE order_id = ?')
                        ->execute(['Refunded', $orderId]);
                }
                
                set_flash('success', 'Order status updated successfully.');
            } catch (PDOException $e) {
                $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')
                    ->execute([$newStatus, $orderId]);
                set_flash('success', 'Order status updated successfully.');
            }
        }
        redirect(url_for('admin/returns.php'));
    }
}

// Get cancelled orders
$cancelledStmt = $pdo->prepare(
    "SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
            u.name, u.email, u.phone
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     WHERE o.status = 'Cancelled'
     ORDER BY o.id DESC"
);
$cancelledStmt->execute();
$cancelledOrders = $cancelledStmt->fetchAll();

// Get return requests (all return-related statuses)
$returnStmt = $pdo->prepare(
    "SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
            u.name, u.email, u.phone,
            DATEDIFF(CURDATE(), COALESCE(o.updated_at, o.created_at)) as days_since_return
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     WHERE o.status IN ('Return Pending', 'Refund Pending', 'Returned', 'Refunded')
     ORDER BY o.id DESC"
);
$returnStmt->execute();
$returnRequests = $returnStmt->fetchAll();

admin_header('Returns & Cancellations');
?>

<style>
.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
}
.status-cancelled { background: #dc3545; color: white; }
.status-return-pending { background: #ffc107; color: #212529; }
.status-refund-pending { background: #17a2b8; color: white; }
.status-returned { background: #fd7e14; color: white; }
.status-refunded { background: #28a745; color: white; }
</style>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h1 class="h4 mb-1">Returns & Cancellations</h1>
        <div class="text-muted">Manage cancelled orders and return requests</div>
    </div>
    <a class="btn btn-outline-dark" href="<?php echo e(url_for('admin/index.php')); ?>">Back to Dashboard</a>
</div>

<!-- Tab Navigation -->
<ul class="nav nav-tabs mb-4" id="returnsTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="cancelled-tab" data-bs-toggle="tab" data-bs-target="#cancelled" type="button" role="tab">
            Cancelled Orders (<?php echo count($cancelledOrders); ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="returns-tab" data-bs-toggle="tab" data-bs-target="#returns" type="button" role="tab">
            Return Requests (<?php echo count($returnRequests); ?>)
        </button>
    </li>
</ul>

<!-- Tab Content -->
<div class="tab-content" id="returnsTabsContent">

    <!-- Cancelled Orders Tab -->
    <div class="tab-pane fade show active" id="cancelled" role="tabpanel">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if (empty($cancelledOrders)): ?>
                    <p class="text-muted text-center py-4">No cancelled orders found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Cancelled Date</th>
                                    <th>Current Status</th>
                                    <th>Update Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cancelledOrders as $order): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo e($order['order_number']); ?></div>
                                        </td>
                                        <td>
                                            <div><?php echo e($order['name']); ?></div>
                                            <div class="text-muted small"><?php echo e($order['email']); ?></div>
                                        </td>
                                        <td class="fw-semibold">₹<?php echo e(number_format((float)$order['total_amount'], 2)); ?></td>
                                        <td><?php echo e($order['created_at']); ?></td>
                                        <td>
                                            <span class="status-badge status-cancelled">Cancelled</span>
                                        </td>
                                        <td>
                                            <form method="post" class="d-flex gap-2">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?php echo e((string)$order['id']); ?>">
                                                <select class="form-select form-select-sm" name="new_status" required>
                                                    <option value="">Change to...</option>
                                                    <option value="Processing">Processing</option>
                                                    <option value="Shipped">Shipped</option>
                                                    <option value="Delivered">Delivered</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url_for('admin/order_view.php') . '?id=' . (string)$order['id']); ?>">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Return Requests Tab -->
    <div class="tab-pane fade" id="returns" role="tabpanel">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if (empty($returnRequests)): ?>
                    <p class="text-muted text-center py-4">No return requests found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Return Date</th>
                                    <th>Days Since</th>
                                    <th>Current Status</th>
                                    <th>Update Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($returnRequests as $order): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo e($order['order_number']); ?></div>
                                        </td>
                                        <td>
                                            <div><?php echo e($order['name']); ?></div>
                                            <div class="text-muted small"><?php echo e($order['email']); ?></div>
                                        </td>
                                        <td class="fw-semibold">₹<?php echo e(number_format((float)$order['total_amount'], 2)); ?></td>
                                        <td><?php echo e($order['created_at']); ?></td>
                                        <td>
                                            <span class="badge <?php echo ($order['days_since_return'] > 7) ? 'bg-danger' : 'bg-success'; ?>">
                                                <?php echo e((string)$order['days_since_return']); ?> days
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = '';
                                            if ($order['status'] === 'Return Pending') $statusClass = 'status-return-pending';
                                            elseif ($order['status'] === 'Refund Pending') $statusClass = 'status-refund-pending';
                                            elseif ($order['status'] === 'Returned') $statusClass = 'status-returned';
                                            elseif ($order['status'] === 'Refunded') $statusClass = 'status-refunded';
                                            ?>
                                            <span class="status-badge <?php echo $statusClass; ?>"><?php echo e($order['status']); ?></span>
                                        </td>
                                        <td>
                                            <form method="post" class="d-flex gap-2">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?php echo e((string)$order['id']); ?>">
                                                <select class="form-select form-select-sm" name="new_status" required>
                                                    <option value="">Change to...</option>
                                                    <?php if ($order['status'] === 'Return Pending'): ?>
                                                        <option value="Refund Pending">Approve Return</option>
                                                        <option value="Delivered">Reject Return</option>
                                                    <?php elseif ($order['status'] === 'Refund Pending'): ?>
                                                        <option value="Refunded">Process Refund</option>
                                                        <option value="Delivered">Cancel Refund</option>
                                                    <?php elseif ($order['status'] === 'Returned'): ?>
                                                        <option value="Refund Pending">Process Refund</option>
                                                        <option value="Delivered">Cancel Return</option>
                                                    <?php elseif ($order['status'] === 'Refunded'): ?>
                                                        <option value="Delivered">Cancel Refund</option>
                                                    <?php endif; ?>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url_for('admin/order_view.php') . '?id=' . (string)$order['id']); ?>">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php
admin_footer();
