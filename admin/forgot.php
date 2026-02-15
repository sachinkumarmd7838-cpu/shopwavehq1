<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = Database::pdo();

$token = get_string('token', 64);
$email = get_string('email', 120);
$otp = '';
$otpSent = false;
$verified = false;

if ($token !== '') {
    $stmt = $pdo->prepare('SELECT id, email, otp_expires_at FROM admin_password_resets WHERE token = ? AND used = 0 AND otp_expires_at > NOW() LIMIT 1');
    $stmt->execute([$token]);
    $reset = $stmt->fetch();
    if ($reset) {
        $email = $reset['email'];
        $verified = true;
    }
}

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 20);

    if ($action === 'send_otp') {
        $email = post_string('email', 120);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Enter a valid email address.');
            redirect('forgot.php');
        }

        $stmt = $pdo->prepare('SELECT id FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if (!$admin) {
            set_flash('error', 'No admin account found with this email.');
            redirect('forgot.php');
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        $pdo->prepare('DELETE FROM admin_password_resets WHERE email = ?')->execute([$email]);
        $pdo->prepare('INSERT INTO admin_password_resets (email, token, otp, otp_expires_at) VALUES (?, ?, ?, ?)')->execute([$email, $token, $otp, $expires]);

        $subject = 'Admin OTP for Password Reset';
        $message = "Your admin OTP is: $otp\n\nValid for 10 minutes.\nShopWaveHQ Admin";
        $headers = "From: sachinkumarmd7838@gmail.com\r\n";
        mail($email, $subject, $message, $headers);

        set_flash('success', 'OTP sent to your admin email.');
        $otpSent = true;
    }

    if ($action === 'verify_otp') {
        $email = post_string('email', 120);
        $otp = post_string('otp', 6);
        $token = post_string('token', 64);

        $stmt = $pdo->prepare('SELECT id FROM admin_password_resets WHERE email = ? AND token = ? AND otp = ? AND used = 0 AND otp_expires_at > NOW() LIMIT 1');
        $stmt->execute([$email, $token, $otp]);
        $reset = $stmt->fetch();

        if (!$reset) {
            set_flash('error', 'Invalid or expired OTP.');
            redirect('forgot.php');
        }

        $verified = true;
    }

    if ($action === 'reset_password') {
        $email = post_string('email', 120);
        $token = post_string('token', 64);
        $password = post_string('password', 255);
        $confirm = post_string('confirm_password', 255);

        if ($password !== $confirm) {
            set_flash('error', 'Passwords do not match.');
            redirect('forgot.php?token=' . urlencode($token));
        }

        if (strlen($password) < 6) {
            set_flash('error', 'Password must be at least 6 characters.');
            redirect('forgot.php?token=' . urlencode($token));
        }

        $stmt = $pdo->prepare('SELECT id FROM admin_password_resets WHERE email = ? AND token = ? AND used = 0 AND otp_expires_at > NOW() LIMIT 1');
        $stmt->execute([$email, $token]);
        $reset = $stmt->fetch();

        if (!$reset) {
            set_flash('error', 'Invalid or expired session.');
            redirect('forgot.php');
        }

        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE email = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $email]);
        $pdo->prepare('UPDATE admin_password_resets SET used = 1 WHERE email = ?')->execute([$email]);

        set_flash('success', 'Admin password reset successfully. Please login.');
        redirect('login.php');
    }
}

function admin_forgot_header(string $title): void
{
    echo '<!doctype html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - ' . e(APP_NAME) . ' Admin</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<style>body{background:#f6f7fb;}.card{border-radius:16px;}</style>';
    echo '</head>';
    echo '<body class="d-flex align-items-center justify-content-center min-vh-100">';
    echo '<div class="w-100" style="max-width:400px;">';

    $flashError = get_flash('error');
    $flashSuccess = get_flash('success');
    if ($flashError) {
        echo '<div class="alert alert-danger">' . e($flashError) . '</div>';
    }
    if ($flashSuccess) {
        echo '<div class="alert alert-success">' . e($flashSuccess) . '</div>';
    }
}

function admin_forgot_footer(): void
{
    echo '</div>';
    echo '</body>';
    echo '</html>';
}

admin_forgot_header('Forgot Password');
?>

<div class="card shadow-sm">
  <div class="card-body p-4">
    <h2 class="h4 mb-4 text-center">Admin Forgot Password</h2>

    <?php if (!$verified): ?>
      <?php if (!$otpSent): ?>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="send_otp">
          <div class="mb-3">
            <label class="form-label">Admin Email</label>
            <input class="form-control" name="email" type="email" value="<?php echo e($email); ?>" required>
          </div>
          <button class="btn btn-dark w-100" type="submit">Send OTP</button>
        </form>
      <?php else: ?>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="verify_otp">
          <input type="hidden" name="email" value="<?php echo e($email); ?>">
          <input type="hidden" name="token" value="<?php echo e($token); ?>">
          <div class="mb-3">
            <label class="form-label">Enter OTP sent to <?php echo e($email); ?></label>
            <input class="form-control" name="otp" maxlength="6" required>
          </div>
          <button class="btn btn-dark w-100" type="submit">Verify OTP</button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="email" value="<?php echo e($email); ?>">
        <input type="hidden" name="token" value="<?php echo e($token); ?>">
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input class="form-control" name="password" type="password" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm Password</label>
          <input class="form-control" name="confirm_password" type="password" required>
        </div>
        <button class="btn btn-dark w-100" type="submit">Reset Password</button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-3">
      <a class="btn btn-link text-decoration-none" href="login.php">Back to Admin Login</a>
    </div>
  </div>
</div>

<?php
admin_forgot_footer();
