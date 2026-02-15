<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

// If already logged in, go to dashboard
if (!empty($_SESSION['admin_id'])) {
    redirect(url_for('admin/index.php'));
}

$email = '';
$flashError = get_flash('error');

if (is_post()) {
    csrf_verify();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        set_flash('error', 'Email and password required.');
        redirect(url_for('admin/login.php'));
    }

    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT id, name, password_hash FROM admins WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
        set_flash('error', 'Invalid credentials.');
        redirect(url_for('admin/login.php'));
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_name'] = (string)$admin['name'];

    redirect(url_for('admin/index.php'));
}

admin_header('Admin Login');
?>

<div class="container py-5" style="max-width: 520px;">
  <div class="card shadow-sm">
    <div class="card-body p-4">
      <h1 class="h4 mb-3">Admin Login</h1>

      <?php if ($flashError): ?>
        <div class="alert alert-danger"><?php echo e($flashError); ?></div>
      <?php endif; ?>

      <form method="post" action="<?php echo e(url_for('admin/login.php')); ?>" autocomplete="off">
        <?php echo csrf_field(); ?>

        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-dark w-100">Login</button>

        <div class="text-center mt-3">
          <a class="text-decoration-none" href="<?php echo e(url_for('admin/forgot.php')); ?>">Forgot Password?</a>
        </div>
      </form>

      <div class="text-muted small mt-3">
          Admin credentials:
          <div><strong>Email:</strong> sachinkumarmd7838@gmail.com</div>
          <div><strong>Password:</strong> Sachin@2006</div>
      </div>
    </div>
  </div>
</div>

<?php
admin_footer();

