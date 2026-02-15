<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 40);
    $id = post_int('id');

    if ($id <= 0) {
      set_flash('error', 'Invalid product.');
      redirect(url_for('admin/products.php'));
    }

    if ($action === 'deactivate') {
        $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
        set_flash('success', 'Product deactivated.');
        redirect(url_for('admin/products.php'));
    }

    if ($action === 'delete') {
        try {
            $pdo->beginTransaction();

            $imgStmt = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ?');
            $imgStmt->execute([$id]);
            $imgs = $imgStmt->fetchAll();

            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);

            foreach ($imgs as $img) {
                $path = str_replace('\\', '/', (string)$img['image_path']);
                if (starts_with($path, 'uploads/products/')) {
                    $file = basename($path);
                    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $file;
                    if (is_file($abs)) {
                        @unlink($abs);
                    }
                }
            }

            $pdo->commit();
            set_flash('success', 'Product deleted.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
            set_flash('error', 'Product could not be deleted (it may be referenced by carts/orders). It has been deactivated instead.');
        }
        redirect(url_for('admin/products.php'));
    }

    set_flash('error', 'Invalid action.');
    redirect(url_for('admin/products.php'));
}

$q = get_string('q', 200);
$categoryId = get_int('category_id');
$active = get_string('active', 10);

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.slug LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}

if ($active === '1') {
    $where[] = 'p.is_active = 1';
}

if ($active === '0') {
    $where[] = 'p.is_active = 0';
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$sql =
    "SELECT p.id, p.name, p.slug, p.price, p.discount_percent, p.is_featured, p.is_active, p.created_at,
            c.name AS category_name,
            i.sku, i.quantity, i.low_stock_threshold,
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     LEFT JOIN inventory i ON i.product_id = p.id
     {$whereSql}
     ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

admin_header('Products');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Products</h1>
    <div class="text-muted">Manage products, images, pricing and stock.</div>
  </div>
  <a class="btn btn-dark" href="<?php echo e(url_for('admin/product_create.php')); ?>">Add Product</a>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="get" action="products.php" class="row g-2 align-items-end">
      <div class="col-lg-5">
        <label class="form-label">Search</label>
        <input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="Search by name or slug">
      </div>

      <div class="col-lg-3">
        <label class="form-label">Category</label>
        <select class="form-select" name="category_id">
          <option value="">All</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?php echo e((string)$c['id']); ?>" <?php echo ((int)$categoryId === (int)$c['id']) ? 'selected' : ''; ?>><?php echo e((string)$c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-2">
        <label class="form-label">Active</label>
        <select class="form-select" name="active">
          <option value="" <?php echo $active === '' ? 'selected' : ''; ?>>All</option>
          <option value="1" <?php echo $active === '1' ? 'selected' : ''; ?>>Active</option>
          <option value="0" <?php echo $active === '0' ? 'selected' : ''; ?>>Inactive</option>
        </select>
      </div>

      <div class="col-lg-2">
        <button class="btn btn-outline-dark w-100" type="submit">Filter</button>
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
            <th style="width:72px;">Image</th>
            <th>Product</th>
            <th>Category</th>
            <th class="text-end">Price</th>
            <th class="text-end">Discount</th>
            <th>SKU</th>
            <th class="text-end">Stock</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <?php
              $qty = (int)($p['quantity'] ?? 0);
              $low = (int)($p['low_stock_threshold'] ?? 0);
              $stockBadge = 'text-bg-success';
              if ($qty <= 0) {
                  $stockBadge = 'text-bg-danger';
              } elseif ($low > 0 && $qty <= $low) {
                  $stockBadge = 'text-bg-warning';
              }
            ?>
            <tr>
              <td>
                <?php if (!empty($p['primary_image'])): ?>
                  <img src="../<?php echo e((string)$p['primary_image']); ?>" alt="" style="width:56px;height:42px;object-fit:cover;border-radius:8px;">
                <?php else: ?>
                  <div class="bg-secondary-subtle" style="width:56px;height:42px;border-radius:8px;"></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="fw-semibold"><?php echo e((string)$p['name']); ?></div>
                <div class="text-muted small"><?php echo e((string)$p['slug']); ?></div>
                <?php if ((int)$p['is_featured'] === 1): ?>
                  <span class="badge text-bg-dark">Featured</span>
                <?php endif; ?>
              </td>
              <td><?php echo e((string)$p['category_name']); ?></td>
              <td class="text-end">₹<?php echo e(number_format((float)$p['price'], 2)); ?></td>
              <td class="text-end"><?php echo e(number_format((float)$p['discount_percent'], 2)); ?>%</td>
              <td><?php echo e((string)($p['sku'] ?? '')); ?></td>
              <td class="text-end"><span class="badge <?php echo e($stockBadge); ?>"><?php echo e((string)$qty); ?></span></td>
              <td>
                <?php if ((int)$p['is_active'] === 1): ?>
                  <span class="badge text-bg-success">Active</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Inactive</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-2">
                  <a class="btn btn-outline-dark btn-sm" href="<?php echo e(url_for('admin/product_edit.php') . '?id=' . (string)$p['id']); ?>">Edit</a>
                  <a class="btn btn-outline-dark btn-sm" href="<?php echo e(url_for('admin/product_images.php') . '?product_id=' . (string)$p['id']); ?>">Images</a>

                  <?php if ((int)$p['is_active'] === 1): ?>
                    <form method="post" action="<?php echo e(url_for('admin/products.php')); ?>" onsubmit="return confirm('Deactivate this product?');">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="id" value="<?php echo e((string)$p['id']); ?>">
                      <button class="btn btn-outline-warning btn-sm" type="submit">Deactivate</button>
                    </form>
                  <?php endif; ?>

                  <form method="post" action="<?php echo e(url_for('admin/products.php')); ?>" onsubmit="return confirm('Delete this product permanently? If it is referenced by carts/orders it will be deactivated instead.');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo e((string)$p['id']); ?>">
                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($products)): ?>
            <tr>
              <td colspan="9" class="text-center text-muted py-4">No products found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
admin_footer();
