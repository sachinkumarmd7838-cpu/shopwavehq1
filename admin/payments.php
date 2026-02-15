<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

$method = get_string('method', 10);
$status = get_string('status', 10);

$where = [];
$params = [];

if ($method !== '') {
    $allowed = ['COD', 'CARD', 'UPI'];
    if (in_array($method, $allowed, true)) {
        $where[] = 'p.method = ?';
        $params[] = $method;
    }
}

if ($status !== '') {
    $allowed = ['Pending', 'Paid', 'Failed'];
    if (in_array($status, $allowed, true)) {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$sql =
    "SELECT p.id, p.method, p.status, p.amount, p.provider, p.provider_reference, p.created_at, p.paid_at,
            o.order_number,
            u.name AS user_name, u.email AS user_email
     FROM payments p
     INNER JOIN orders o ON o.id = p.order_id
     INNER JOIN users u ON u.id = p.user_id
     {$whereSql}
     ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

admin_header('Payments');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Payments</h1>
    <div class="text-muted">View payment records (demo gateway-ready).</div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="get" action="payments.php" class="row g-2 align-items-end">
      <div class="col-lg-4">
        <label class="form-label">Method</label>
        <select class="form-select" name="method">
          <option value="" <?php echo $method === '' ? 'selected' : ''; ?>>All</option>
          <?php foreach (['COD','CARD','UPI'] as $m): ?>
            <option value="<?php echo e($m); ?>" <?php echo $method === $m ? 'selected' : ''; ?>><?php echo e($m); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-4">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
          <option value="" <?php echo $status === '' ? 'selected' : ''; ?>>All</option>
          <?php foreach (['Pending','Paid','Failed'] as $s): ?>
            <option value="<?php echo e($s); ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-4">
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
            <th>Method</th>
            <th>Status</th>
            <th class="text-end">Amount</th>
            <th>Created</th>
            <th>Paid At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <?php
              $badge = 'text-bg-secondary';
              if ($p['status'] === 'Paid') $badge = 'text-bg-success';
              if ($p['status'] === 'Pending') $badge = 'text-bg-warning';
              if ($p['status'] === 'Failed') $badge = 'text-bg-danger';
              if ($p['status'] === 'Refunded') $badge = 'text-bg-info';
            ?>
            <tr>
              <td>
                <div class="fw-semibold"><?php echo e((string)$p['order_number']); ?></div>
                <div class="text-muted small">Payment ID: <?php echo e((string)$p['id']); ?></div>
              </td>
              <td>
                <div class="fw-semibold"><?php echo e((string)$p['user_name']); ?></div>
                <div class="text-muted small"><?php echo e((string)$p['user_email']); ?></div>
              </td>
              <td><?php echo e((string)$p['method']); ?></td>
              <td><span class="badge <?php echo e($badge); ?>"><?php echo e((string)$p['status']); ?></span></td>
              <td class="text-end">₹<?php echo e(number_format((float)$p['amount'], 2)); ?></td>
              <td><?php echo e((string)$p['created_at']); ?></td>
              <td><?php echo e((string)($p['paid_at'] ?? '')); ?></td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($payments)): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">No payments found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
admin_footer();
