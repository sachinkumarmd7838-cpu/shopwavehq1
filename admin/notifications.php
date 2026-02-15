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
        $pdo->prepare('DELETE FROM notifications WHERE id = ?')->execute([$id]);
        set_flash('success', 'Notification deleted.');
      redirect(url_for('admin/notifications.php'));
    }
    if ($action === 'clear_all') {
        $pdo->prepare('DELETE FROM notifications')->execute([]);
        set_flash('success', 'All notifications cleared.');
      redirect(url_for('admin/notifications.php'));
    }
}

$channel = get_string('channel', 20);
$event = get_string('event', 40);
$status = get_string('status', 20);
$q = get_string('q', 200);

$where = [];
$params = [];

if ($channel !== '') {
    $where[] = 'channel = ?';
    $params[] = $channel;
}

if ($event !== '') {
    $where[] = 'event = ?';
    $params[] = $event;
}

if ($status !== '') {
    $where[] = 'status = ?';
    $params[] = $status;
}

if ($q !== '') {
    $where[] = '(recipient LIKE ? OR message LIKE ? OR provider_response LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$stmt = $pdo->prepare(
    "SELECT id, channel, event, recipient, status, message, provider, provider_response, created_at
     FROM notifications
     {$whereSql}
     ORDER BY id DESC
     LIMIT 200"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$channels = ['WHATSAPP', 'EMAIL', 'SMS'];
$events = ['ORDER_PLACED', 'ORDER_CONFIRMED'];
$statuses = ['SENT', 'FAILED', 'LOGGED_ONLY'];

admin_header('Notifications');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Notifications</h1>
    <div class="text-muted">WhatsApp, Email and SMS logs (latest 200).</div>
  </div>
  <form method="post" style="display:inline;" onsubmit="return confirm('Clear all notifications? This cannot be undone.');">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="clear_all">
    <button class="btn btn-outline-danger" type="submit">Clear All</button>
  </form>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="get" action="<?php echo e(url_for('admin/notifications.php')); ?>" class="row g-2 align-items-end">
      <div class="col-lg-3">
        <label class="form-label">Channel</label>
        <select class="form-select" name="channel">
          <option value="">All</option>
          <?php foreach ($channels as $c): ?>
            <option value="<?php echo e($c); ?>" <?php echo $channel === $c ? 'selected' : ''; ?>><?php echo e($c); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-3">
        <label class="form-label">Event</label>
        <select class="form-select" name="event">
          <option value="">All</option>
          <?php foreach ($events as $ev): ?>
            <option value="<?php echo e($ev); ?>" <?php echo $event === $ev ? 'selected' : ''; ?>><?php echo e($ev); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-2">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
          <option value="">All</option>
          <?php foreach ($statuses as $st): ?>
            <option value="<?php echo e($st); ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-4">
        <label class="form-label">Search</label>
        <input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="recipient/message/response">
      </div>

      <div class="col-12">
        <button class="btn btn-outline-dark" type="submit">Filter</button>
        <a class="btn btn-outline-secondary" href="<?php echo e(url_for('admin/notifications.php')); ?>">Reset</a>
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
            <th>ID</th>
            <th>Channel</th>
            <th>Event</th>
            <th>Status</th>
            <th>Recipient</th>
            <th>Created</th>
            <th>Message</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
              $badge = 'text-bg-secondary';
              if ($r['status'] === 'SENT') $badge = 'text-bg-success';
              if ($r['status'] === 'FAILED') $badge = 'text-bg-danger';
              if ($r['status'] === 'LOGGED_ONLY') $badge = 'text-bg-warning';
            ?>
            <tr>
              <td><?php echo e((string)$r['id']); ?></td>
              <td><span class="badge text-bg-dark"><?php echo e((string)$r['channel']); ?></span></td>
              <td><?php echo e((string)$r['event']); ?></td>
              <td><span class="badge <?php echo e($badge); ?>"><?php echo e((string)$r['status']); ?></span></td>
              <td><?php echo e((string)$r['recipient']); ?></td>
              <td><?php echo e((string)$r['created_at']); ?></td>
              <td style="max-width:520px;white-space:pre-wrap;">
                <?php echo e((string)$r['message']); ?>
                <?php if (!empty($r['provider'])): ?>
                  <div class="text-muted small mt-1">Provider: <?php echo e((string)$r['provider']); ?></div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this notification?');">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo e((string)$r['id']); ?>">
                  <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($rows)): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">No notifications found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
admin_footer();
