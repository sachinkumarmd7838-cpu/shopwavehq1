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
        // Check if category has products
        $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM products WHERE category_id = ?');
        $stmt->execute([$id]);
        $count = (int)$stmt->fetch()['c'];

        if ($count > 0) {
            set_flash('error', 'Cannot delete category with products. Move or delete products first.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Category deleted successfully.');
        }
        redirect('categories.php');
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

admin_header('Categories');
?>

<?php $flash = get_flash('success'); if ($flash): ?>
  <div class="alert alert-success"><?php echo e($flash); ?></div>
<?php endif; ?>
<?php $flash = get_flash('error'); if ($flash): ?>
  <div class="alert alert-danger"><?php echo e($flash); ?></div>
<?php endif; ?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-0">Categories</h1>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Name</th>
            <th>Slug</th>
            <th>Active</th>
            <th>Products</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $c):
            $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM products WHERE category_id = ?');
            $stmt->execute([$c['id']]);
            $productCount = (int)$stmt->fetch()['c'];
          ?>
            <tr>
              <td><?php echo e((string)$c['name']); ?></td>
              <td><code><?php echo e((string)$c['slug']); ?></code></td>
              <td>
                <?php if ((int)$c['is_active'] === 1): ?>
                  <span class="badge text-bg-success">Active</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Inactive</span>
                <?php endif; ?>
              </td>
              <td><?php echo $productCount; ?></td>
              <td>
                <?php if ($productCount === 0): ?>
                  <form method="post" onsubmit="return confirm('Delete this category?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo e((string)$c['id']); ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                  </form>
                <?php else: ?>
                  <span class="text-muted small">Cannot delete</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($categories)): ?>
            <tr>
              <td colspan="5" class="text-center text-muted">No categories found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
admin_footer();
