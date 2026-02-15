<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

$adminId = (int)$_SESSION['admin_id'];

$stmt = $pdo->prepare('SELECT id, name, email FROM admins WHERE id = ? LIMIT 1');
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

if (!$admin) {
    http_response_code(404);
    exit('Admin not found');
}

// Try to fetch avatar if column exists
try {
    $stmt = $pdo->prepare('SELECT avatar FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([$adminId]);
    $admin['avatar'] = $stmt->fetchColumn();
} catch (PDOException $e) {
    $admin['avatar'] = null;
}

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 20);

    if ($action === 'update_profile') {
        $name = post_string('name', 100);
        $email = post_string('email', 120);

        if ($name === '' || $email === '') {
            set_flash('error', 'Name and email are required.');
            redirect('profile.php');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Invalid email address.');
            redirect('profile.php');
        }

        // Check email uniqueness
        $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM admins WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $adminId]);
        if ((int)$stmt->fetch()['c'] > 0) {
            set_flash('error', 'Email already in use.');
            redirect('profile.php');
        }

        $pdo->prepare('UPDATE admins SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $adminId]);
        $_SESSION['admin_name'] = $name;
        set_flash('success', 'Profile updated.');
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $current = post_string('current_password', 255);
        $new = post_string('new_password', 255);
        $confirm = post_string('confirm_password', 255);

        if ($current === '' || $new === '' || $confirm === '') {
            set_flash('error', 'All password fields are required.');
            redirect('profile.php');
        }

        if ($new !== $confirm) {
            set_flash('error', 'New passwords do not match.');
            redirect('profile.php');
        }

        if (strlen($new) < 6) {
            set_flash('error', 'Password must be at least 6 characters.');
            redirect('profile.php');
        }

        // Verify current password
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $hash = $stmt->fetch()['password_hash'];

        if (!password_verify($current, $hash)) {
            set_flash('error', 'Current password is incorrect.');
            redirect('profile.php');
        }

        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$newHash, $adminId]);
        set_flash('success', 'Password changed.');
        redirect('profile.php');
    }

    if ($action === 'upload_avatar') {
        $paths = upload_images('avatar', 'uploads/admins', 1);
        if (!empty($paths)) {
            try {
                $pdo->prepare('UPDATE admins SET avatar = ? WHERE id = ?')->execute([$paths[0], $adminId]);
                set_flash('success', 'Avatar updated.');
            } catch (PDOException $e) {
                set_flash('error', 'Avatar column not found. Please run database migration.');
            }
        } else {
            set_flash('error', 'Failed to upload avatar.');
        }
        redirect('profile.php');
    }
}

admin_header('My Profile');
?>

<?php $flash = get_flash('success'); if ($flash): ?>
  <div class="alert alert-success"><?php echo e($flash); ?></div>
<?php endif; ?>
<?php $flash = get_flash('error'); if ($flash): ?>
  <div class="alert alert-danger"><?php echo e($flash); ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body text-center">
        <h2 class="h6 mb-3">Avatar</h2>
        <?php if (!empty($admin['avatar'])): ?>
          <img src="../<?php echo e((string)$admin['avatar']); ?>" class="rounded-circle mb-3" style="width:120px;height:120px;object-fit:cover;border:4px solid #e5e7eb;" alt="">
        <?php else: ?>
          <div class="rounded-circle mx-auto mb-3" style="width:120px;height:120px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:2rem;color:#6b7280;">
            <?php echo strtoupper(substr((string)$admin['name'], 0, 2)); ?>
          </div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="upload_avatar">
          <input class="form-control mb-2" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
          <button class="btn btn-dark w-100" type="submit">Upload Avatar</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-3">Profile Information</h2>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input class="form-control" name="name" value="<?php echo e((string)$admin['name']); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" name="email" value="<?php echo e((string)$admin['email']); ?>" required>
          </div>
          <button class="btn btn-dark" type="submit">Save Changes</button>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6 mb-3">Change Password</h2>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="change_password">
          <div class="mb-3">
            <label class="form-label">Current Password</label>
            <input class="form-control" name="current_password" type="password" required>
          </div>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <input class="form-control" name="new_password" type="password" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input class="form-control" name="confirm_password" type="password" required>
          </div>
          <button class="btn btn-dark" type="submit">Change Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
admin_footer();
