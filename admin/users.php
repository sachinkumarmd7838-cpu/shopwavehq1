<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 30);
    $id = post_int('id');

    if ($id <= 0) {
        set_flash('error', 'Invalid user.');
        redirect('users.php');
    }

    if ($action === 'block') {
        $pdo->prepare('UPDATE users SET is_blocked = 1 WHERE id = ?')->execute([$id]);
        set_flash('success', 'User blocked.');
        redirect('users.php');
    }

    if ($action === 'unblock') {
        $pdo->prepare('UPDATE users SET is_blocked = 0 WHERE id = ?')->execute([$id]);
        set_flash('success', 'User unblocked.');
        redirect('users.php');
    }

    set_flash('error', 'Invalid action.');
    redirect('users.php');
}

$q = get_string('q', 120);

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$stmt = $pdo->prepare(
    "SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders_count
     FROM users u
     {$whereSql}
     ORDER BY u.id DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

admin_header('Users');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Users</h1>
    <div class="text-muted">View users and block/unblock access.</div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="get" action="users.php" class="row g-2 align-items-end">
      <div class="col-lg-10">
        <label class="form-label">Search</label>
        <input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="Name, email, phone">
      </div>
      <div class="col-lg-2">
        <button class="btn btn-outline-dark w-100" type="submit">Search</button>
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
            <th>User</th>
            <th>Phone</th>
            <th class="text-end">Orders</th>
            <th>Status</th>
            <th>Created</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <div class="fw-semibold"><?php echo e((string)$u['name']); ?></div>
                <div class="text-muted small"><?php echo e((string)$u['email']); ?></div>
              </td>
              <td><?php echo e((string)($u['phone'] ?? '')); ?></td>
              <td class="text-end"><?php echo e((string)($u['orders_count'] ?? '0')); ?></td>
              <td>
                <?php if ((int)$u['is_blocked'] === 1): ?>
                  <span class="badge text-bg-danger">Blocked</span>
                <?php else: ?>
                  <span class="badge text-bg-success">Active</span>
                <?php endif; ?>
              </td>
              <td><?php echo e((string)$u['created_at']); ?></td>
              <td class="text-end">
                <?php if ((int)$u['is_blocked'] === 1): ?>
                  <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Unblock this user?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="unblock">
                    <input type="hidden" name="id" value="<?php echo e((string)$u['id']); ?>">
                    <button class="btn btn-outline-success btn-sm" type="submit">Unblock</button>
                  </form>
                <?php else: ?>
                  <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Block this user? They will not be able to login/checkout.');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="block">
                    <input type="hidden" name="id" value="<?php echo e((string)$u['id']); ?>">
                    <button class="btn btn-outline-danger btn-sm" type="submit">Block</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($users)): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">No users found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
admin_footer();
