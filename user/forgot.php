<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = Database::pdo();

$email = get_string('email', 120);
$otpSent = false;
$verified = false;
$storedOtp = '';
$expiresAt = '';

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 20);

    if ($action === 'send_otp') {
        $email = post_string('email', 120);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Enter a valid email address.');
            redirect('forgot.php');
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            set_flash('error', 'No account found with this email.');
            redirect('forgot.php');
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
        $pdo->prepare('INSERT INTO password_resets (email, token, otp, otp_expires_at) VALUES (?, ?, ?, ?)')->execute([$email, 'dummy', $otp, $expires]);

        // Store email in session
        $_SESSION['reset_email'] = $email;

        set_flash('success', "Your OTP is: <strong style='color:green;font-size:24px;'>$otp</strong><br>Valid for 30 minutes.");
        $otpSent = true;
    }

    if ($action === 'verify_otp') {
        $email = post_string('email', 120);
        $otp = post_string('otp', 6);

        // Debug: Check what's in database
        $debug = $pdo->prepare('SELECT otp, otp_expires_at, used FROM password_resets WHERE email = ? ORDER BY id DESC LIMIT 1');
        $debug->execute([$email]);
        $row = $debug->fetch();
        
        if ($row) {
            error_log("Debug: Email=$email, OTP=$otp, DB_OTP={$row['otp']}, Used={$row['used']}, Expires={$row['otp_expires_at']}, Now=" . date('Y-m-d H:i:s'));
        }

        $stmt = $pdo->prepare('SELECT otp_expires_at FROM password_resets WHERE email = ? AND otp = ? AND used = 0 AND otp_expires_at > NOW() LIMIT 1');
        $stmt->execute([$email, $otp]);
        $reset = $stmt->fetch();

        if (!$reset) {
            set_flash('error', 'Invalid or expired OTP. Check XAMPP logs for debug info.');
            redirect('forgot.php');
        }

        $verified = true;
        $expiresAt = $reset['otp_expires_at'];
    }

    if ($action === 'reset_password') {
        $email = post_string('email', 120);
        $password = post_string('password', 255);
        $confirm = post_string('confirm_password', 255);

        if ($password !== $confirm) {
            set_flash('error', 'Passwords do not match.');
            redirect('forgot.php');
        }

        if (strlen($password) < 6) {
            set_flash('error', 'Password must be at least 6 characters.');
            redirect('forgot.php');
        }

        $stmt = $pdo->prepare('SELECT id FROM password_resets WHERE email = ? AND used = 0 AND otp_expires_at > NOW() LIMIT 1');
        $stmt->execute([$email]);
        $reset = $stmt->fetch();

        if (!$reset) {
            set_flash('error', 'Session expired. Please start over.');
            redirect('forgot.php');
        }

        $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $email]);
        $pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = ?')->execute([$email]);

        set_flash('success', 'Password reset successfully. Please login.');
        redirect('login.php');
    }
}

user_header('Forgot Password');
?>

<?php $flash = get_flash('success'); if ($flash): ?>
  <div class="alert alert-success"><?php echo $flash; ?></div>
<?php endif; ?>
<?php $flash = get_flash('error'); if ($flash): ?>
  <div class="alert alert-danger"><?php echo e($flash); ?></div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-lg-5">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body p-4">
        <h2 class="h4 mb-4 text-center">Forgot Password</h2>

        <?php if (!$verified): ?>
          <?php if (!$otpSent): ?>
            <form method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="send_otp">
              <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" name="email" type="email" value="<?php echo e($email); ?>" required>
              </div>
              <button class="btn btn-dark w-100" type="submit">Send OTP</button>
            </form>
          <?php else: ?>
            <form method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="verify_otp">
              <input type="hidden" name="email" value="<?php echo e($_SESSION['reset_email'] ?? ''); ?>">
              <div class="mb-3">
                <label class="form-label">Enter OTP</label>
                <input class="form-control" name="otp" maxlength="6" required>
              </div>
              <button class="btn btn-dark w-100" type="submit">Verify OTP</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <form method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="email" value="<?php echo e($_SESSION['reset_email'] ?? ''); ?>">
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
          <a class="btn btn-link text-decoration-none" href="login.php">Back to Login</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
