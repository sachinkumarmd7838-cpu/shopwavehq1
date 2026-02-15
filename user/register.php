<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

if (user_is_logged_in()) {
    redirect('index.php');
}

$name = '';
$email = '';
$phone = '';

if (is_post()) {
    csrf_verify();

    $name = post_string('name', 120);
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = post_string('phone', 30);
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        set_flash('error', 'Name, email and password are required.');
        redirect('register.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Please provide a valid email address.');
        redirect('register.php');
    }

    if (mb_strlen($password) < 6) {
        set_flash('error', 'Password must be at least 6 characters.');
        redirect('register.php');
    }

    $pdo = Database::pdo();

    $exists = $pdo->prepare('SELECT COUNT(*) AS c FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ((int)$exists->fetch()['c'] > 0) {
        set_flash('error', 'Email is already registered. Please login.');
        redirect('register.php');
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, is_blocked) VALUES (?, ?, ?, ?, 0)');
    $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $hash]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
    $_SESSION['user_name'] = $name;

    redirect('index.php');
}

$flashError = get_flash('error');

user_header('Register');
?>

<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-1">Create account</h1>
        <div class="text-muted mb-3">Join <?php echo e(APP_NAME); ?> to start shopping.</div>

        <?php if ($flashError): ?>
          <div class="alert alert-danger"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <form method="post" action="register.php">
          <?php echo csrf_field(); ?>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name</label>
              <input class="form-control" name="name" value="<?php echo e($name); ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input class="form-control" name="phone" value="<?php echo e($phone); ?>">
            </div>

            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" value="<?php echo e($email); ?>" required>
            </div>

            <div class="col-12">
              <label class="form-label">Password</label>
              <input type="password" class="form-control" name="password" required>
            </div>

            <div class="col-12">
              <button type="submit" class="btn btn-dark w-100">Create Account</button>
            </div>

            <div class="col-12 text-center">
              <a href="login.php">Already have an account? Login</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
