<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

$productId = get_int('product_id');
if ($productId <= 0) {
    http_response_code(404);
    exit('Not found');
}

$productStmt = $pdo->prepare('SELECT id, name FROM products WHERE id = ? LIMIT 1');
$productStmt->execute([$productId]);
$product = $productStmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Not found');
}

function absolute_path_for_upload(string $relativePath): ?string
{
    $relativePath = str_replace('\\', '/', $relativePath);
    if (!starts_with($relativePath, 'uploads/products/')) {
        return null;
    }

    $file = basename($relativePath);
    if ($file === '' || $file !== basename($file)) {
        return null;
    }

    $projectRoot = dirname(__DIR__);
    return $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $file;
}

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 40);

    try {
        $pdo->beginTransaction();

        if ($action === 'upload') {
            $paths = upload_images('images', 'uploads/products', 8);
            if (!empty($paths)) {
                $existing = $pdo->prepare('SELECT COUNT(*) AS c FROM product_images WHERE product_id = ?');
                $existing->execute([$productId]);
                $hasAny = ((int)$existing->fetch()['c']) > 0;

                $sort = 1;
                $maxSortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) AS m FROM product_images WHERE product_id = ?');
                $maxSortStmt->execute([$productId]);
                $sort = ((int)$maxSortStmt->fetch()['m']) + 1;

                foreach ($paths as $idx => $path) {
                    $isPrimary = (!$hasAny && $idx === 0) ? 1 : 0;
                    $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order, is_primary) VALUES (?, ?, ?, ?)')
                        ->execute([$productId, $path, $sort, $isPrimary]);
                    $sort++;
                }
            }

            $pdo->commit();
            set_flash('success', 'Images uploaded successfully.');
            redirect(url_for('admin/product_images.php') . '?product_id=' . $productId);
        }

        if ($action === 'set_primary') {
            $imageId = post_int('image_id');

            $imgStmt = $pdo->prepare('SELECT id FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $productId]);
            if (!$imgStmt->fetch()) {
                throw new RuntimeException('Invalid image');
            }

            $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
            $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ?')->execute([$imageId]);

            $pdo->commit();
            set_flash('success', 'Primary image updated.');
            redirect(url_for('admin/product_images.php') . '?product_id=' . $productId);
        }

        if ($action === 'delete') {
            $imageId = post_int('image_id');

            $imgStmt = $pdo->prepare('SELECT id, image_path, is_primary FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $productId]);
            $img = $imgStmt->fetch();
            if (!$img) {
                throw new RuntimeException('Invalid image');
            }

            $pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([$imageId]);

            $abs = absolute_path_for_upload((string)$img['image_path']);
            if ($abs && is_file($abs)) {
                @unlink($abs);
            }

            if ((int)$img['is_primary'] === 1) {
                $nextStmt = $pdo->prepare('SELECT id FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1');
                $nextStmt->execute([$productId]);
                $next = $nextStmt->fetch();
                if ($next) {
                    $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ?')->execute([(int)$next['id']]);
                }
            }

            $pdo->commit();
            set_flash('success', 'Image deleted.');
            redirect(url_for('admin/product_images.php') . '?product_id=' . $productId);
        }

        $pdo->rollBack();
        set_flash('error', 'Invalid action.');
        redirect(url_for('admin/product_images.php') . '?product_id=' . $productId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Failed to update images.');
        redirect(url_for('admin/product_images.php') . '?product_id=' . $productId);
    }
}

$imagesStmt = $pdo->prepare('SELECT id, image_path, sort_order, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
$imagesStmt->execute([$productId]);
$images = $imagesStmt->fetchAll();

admin_header('Product Images');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Images</h1>
    <div class="text-muted"><?php echo e((string)$product['name']); ?></div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-dark" href="<?php echo e(url_for('admin/product_edit.php') . '?id=' . (string)$productId); ?>">Back to Edit</a>
    <a class="btn btn-outline-dark" href="<?php echo e(url_for('admin/products.php')); ?>">Products</a>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="post" action="<?php echo e(url_for('admin/product_images.php') . '?product_id=' . (string)$productId); ?>" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="upload">
      <div class="row g-2 align-items-end">
        <div class="col-lg-8">
          <label class="form-label">Upload Images</label>
          <input class="form-control" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="col-lg-4">
          <button class="btn btn-dark w-100" type="submit">Upload</button>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($images as $img): ?>
    <div class="col-md-4 col-lg-3">
      <div class="card shadow-sm h-100">
        <img src="../<?php echo e((string)$img['image_path']); ?>" class="card-img-top" style="height:160px;object-fit:cover;" alt="">
        <div class="card-body">
          <?php if ((int)$img['is_primary'] === 1): ?>
            <div class="badge text-bg-success mb-2">Primary</div>
          <?php else: ?>
            <div class="badge text-bg-secondary mb-2">Secondary</div>
          <?php endif; ?>

          <div class="d-flex gap-2">
            <?php if ((int)$img['is_primary'] !== 1): ?>
              <form method="post" action="product_images.php?product_id=<?php echo e((string)$productId); ?>" class="flex-fill">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="set_primary">
                <input type="hidden" name="image_id" value="<?php echo e((string)$img['id']); ?>">
                <button class="btn btn-outline-dark btn-sm w-100" type="submit">Make Primary</button>
              </form>
            <?php endif; ?>

            <form method="post" action="product_images.php?product_id=<?php echo e((string)$productId); ?>" class="flex-fill" onsubmit="return confirm('Delete this image?');">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="image_id" value="<?php echo e((string)$img['id']); ?>">
              <button class="btn btn-outline-danger btn-sm w-100" type="submit">Delete</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (empty($images)): ?>
    <div class="col-12">
      <div class="alert alert-info">No images yet. Upload at least one image for best storefront experience.</div>
    </div>
  <?php endif; ?>
</div>

<?php
admin_footer();
