<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 20);
    $id = post_int('id');

    if ($action === 'delete' && $id > 0) {
        try {
            $pdo->beginTransaction();
            // Delete order items
            $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$id]);
            // Delete payment record if exists
            $pdo->prepare('DELETE FROM payments WHERE order_id = ?')->execute([$id]);
            // Delete order
            $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
            $pdo->commit();
            set_flash('success', 'Order deleted successfully.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to delete order.');
        }
        redirect(url_for('admin/orders.php'));
    }
}

$q = get_string('q', 80);
$status = get_string('status', 20);

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(o.order_number LIKE ? OR u.email LIKE ? OR u.name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if ($status !== '') {
    $allowed = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    if (in_array($status, $allowed, true)) {
        $where[] = 'o.status = ?';
        $params[] = $status;
    }
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$sql =
    "SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
            u.name AS user_name, u.email AS user_email,
            p.method AS payment_method, p.status AS payment_status
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     LEFT JOIN payments p ON p.order_id = o.id
     {$whereSql}
     ORDER BY o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

admin_header('Orders');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Orders</h1>
    <div class="text-muted">View orders and update status.</div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="get" action="<?php echo e(url_for('admin/orders.php')); ?>" class="row g-2 align-items-end">
      <div class="col-lg-6">
        <label class="form-label">Search</label>
        <input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="Order #, customer name/email">
      </div>
      <div class="col-lg-3">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
          <option value="">All</option>
          <?php foreach (['Pending','Processing','Shipped','Delivered','Cancelled'] as $st): ?>
            <option value="<?php echo e($st); ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-3">
        <button class="btn btn-outline-dark w-100" type="submit">Filter</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th>Order</th>
            <th>Customer</th>
            <th>Payment</th>
            <th>Status</th>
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

              $pStatus = (string)($o['payment_status'] ?? '');
              $pBadge = 'text-bg-secondary';
              if ($pStatus === 'Paid') $pBadge = 'text-bg-success';
              if ($pStatus === 'Pending') $pBadge = 'text-bg-warning';
              if ($pStatus === 'Failed') $pBadge = 'text-bg-danger';
            ?>
            <tr>
              <td>
                <div class="fw-semibold"><?php echo e((string)$o['order_number']); ?></div>
                <div class="text-muted small">ID: <?php echo e((string)$o['id']); ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?php echo e((string)$o['user_name']); ?></div>
                <div class="text-muted small"><?php echo e((string)$o['user_email']); ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?php echo e((string)($o['payment_method'] ?? 'N/A')); ?></div>
                <span class="badge <?php echo e($pBadge); ?>"><?php echo e($pStatus !== '' ? $pStatus : 'N/A'); ?></span>
              </td>
              <td><span class="badge <?php echo e($badge); ?>"><?php echo e((string)$o['status']); ?></span></td>
              <td class="text-end">₹<?php echo e(number_format((float)$o['total_amount'], 2)); ?></td>
              <td><?php echo e((string)$o['created_at']); ?></td>
              <td class="text-end">
                <div class="btn-group" role="group">
                  <a class="btn btn-outline-dark btn-sm" href="<?php echo e(url_for('admin/order_view.php') . '?id=' . (string)$o['id']); ?>">View</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Delete this order and all related data?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo e((string)$o['id']); ?>">
                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($orders)): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">No orders found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
admin_footer();
