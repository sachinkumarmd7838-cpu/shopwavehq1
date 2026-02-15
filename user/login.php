<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

if (user_is_logged_in()) {
    redirect('index.php');
}

$returnTo = get_string('return_to', 500);
$email = '';

if (is_post()) {
    csrf_verify();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $returnTo = trim((string)($_POST['return_to'] ?? ''));

    if ($email === '' || $password === '') {
        set_flash('error', 'Email and password are required.');
        redirect('login.php');
    }

    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, is_blocked FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        set_flash('error', 'Invalid credentials.');
        redirect('login.php');
    }

    if ((int)$user['is_blocked'] === 1) {
        set_flash('error', 'Your account is blocked. Please contact support.');
        redirect('login.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = (string)$user['name'];

    $basePath = parse_url((string)BASE_URL, PHP_URL_PATH) ?? '/';
    if ($returnTo !== '' && starts_with($returnTo, $basePath)) {
      header('Location: ' . $returnTo);
      exit;
    }

    redirect('index.php');
}

$flashError = get_flash('error');

user_header('Login');
?>

<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-1">Login</h1>
        <div class="text-muted mb-3">Welcome back to <?php echo e(APP_NAME); ?>.</div>

        <?php if ($flashError): ?>
          <div class="alert alert-danger"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="return_to" value="<?php echo e($returnTo); ?>">

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="remember" name="remember">
              <label class="form-check-label" for="remember">Remember me</label>
            </div>
            <a class="text-decoration-none" href="forgot.php">Forgot Password?</a>
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>

          <button type="submit" class="btn btn-dark w-100">Login</button>

          <div class="text-center mt-3">
            <a href="register.php">Create an account</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
