<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

$totalOrders = (int)$pdo->query('SELECT COUNT(*) AS c FROM orders')->fetch()['c'];

$revenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) AS s FROM payments WHERE status = 'Paid'")->fetch()['s'];
$revenue = (string)$revenue;

$totalUsers = (int)$pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];

$lowStockItems = $pdo->query(
    'SELECT p.id, p.name, i.sku, i.quantity, i.low_stock_threshold
     FROM inventory i
     INNER JOIN products p ON p.id = i.product_id
     WHERE i.quantity <= i.low_stock_threshold
     ORDER BY i.quantity ASC
     LIMIT 10'
)->fetchAll();

admin_header('Dashboard');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h3 mb-0">Dashboard</h1>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted">Total Orders</div>
        <div class="fs-3 fw-semibold"><?php echo e((string)$totalOrders); ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted">Revenue (Paid)</div>
        <div class="fs-3 fw-semibold">₹<?php echo e(number_format((float)$revenue, 2)); ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted">Users</div>
        <div class="fs-3 fw-semibold"><?php echo e((string)$totalUsers); ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <h2 class="h5">Low Stock Alerts</h2>

    <?php if (empty($lowStockItems)): ?>
      <div class="text-muted">No low stock items.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Product</th>
              <th>SKU</th>
              <th class="text-end">Qty</th>
              <th class="text-end">Threshold</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lowStockItems as $row): ?>
              <tr>
                <td><?php echo e((string)$row['name']); ?></td>
                <td><?php echo e((string)$row['sku']); ?></td>
                <td class="text-end"><?php echo e((string)$row['quantity']); ?></td>
                <td class="text-end"><?php echo e((string)$row['low_stock_threshold']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
admin_footer();
