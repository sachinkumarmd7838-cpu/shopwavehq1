<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

user_header('Contact Support');

?>

<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card shadow-sm" style="border-radius:12px;">
      <div class="card-body p-4">
        <h2 class="h5 mb-2">Contact Support</h2>
        <p class="text-muted">If you need help, use chat support or email us at <strong><?php echo e(CONTACT_EMAIL); ?></strong>.</p>
        <p>
          <a class="btn btn-primary me-2" href="<?php echo e(url_for('user/chat.php')); ?>">Open Chat</a>
          <a class="btn btn-outline-dark" href="mailto:<?php echo e(CONTACT_EMAIL); ?>">Email Support</a>
        </p>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
