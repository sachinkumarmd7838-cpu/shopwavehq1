<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

require_admin_login();

$pdo = Database::pdo();

function unique_product_slug(PDO $pdo, string $base, ?int $excludeId = null): string
{
    $slug = $base;
    for ($i = 0; $i < 20; $i++) {
        if ($excludeId) {
            $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM products WHERE slug = ? AND id <> ?');
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM products WHERE slug = ?');
            $stmt->execute([$slug]);
        }

        $count = (int)$stmt->fetch()['c'];
        if ($count === 0) {
            return $slug;
        }

        $slug = $base . '-' . ($i + 2);
    }

    return $base . '-' . bin2hex(random_bytes(3));
}

$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

$name = '';
$categoryId = $categories[0]['id'] ?? '';
$description = '';
$price = '0.00';
$discountPercent = '0.00';
$isFeatured = 0;
$isActive = 1;

$sku = '';
$quantity = 0;
$lowStock = 5;

if (is_post()) {
    csrf_verify();

    $name = post_string('name', 190);
    $categoryId = post_int('category_id');
    $description = post_string('description', 20000);

    $price = post_string('price', 20);
    $discountPercent = post_string('discount_percent', 20);

    $isFeatured = post_int('is_featured') ? 1 : 0;
    $isActive = post_int('is_active') ? 1 : 0;

    $sku = post_string('sku', 64);
    $quantity = post_int('quantity');
    $lowStock = post_int('low_stock_threshold', 5);

    if ($name === '' || $categoryId <= 0) {
      set_flash('error', 'Name and category are required.');
      redirect(url_for('admin/product_create.php'));
    }

    if ($sku === '') {
        set_flash('error', 'SKU is required.');
        redirect(url_for('admin/product_create.php'));
    }

    $priceFloat = (float)$price;
    $discountFloat = (float)$discountPercent;

    if ($priceFloat < 0 || $discountFloat < 0 || $discountFloat > 100) {
        set_flash('error', 'Please provide valid price / discount.');
        redirect(url_for('admin/product_create.php'));
    }

    if ($quantity < 0) {
        set_flash('error', 'Quantity cannot be negative.');
        redirect(url_for('admin/product_create.php'));
    }

    $baseSlug = slugify($name);

    try {
        $pdo->beginTransaction();

        $slug = unique_product_slug($pdo, $baseSlug, null);

        $stmt = $pdo->prepare('INSERT INTO products (name, slug, category_id, description, price, discount_percent, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $slug, $categoryId, $description !== '' ? $description : null, number_format($priceFloat, 2, '.', ''), number_format($discountFloat, 2, '.', ''), $isFeatured, $isActive]);

        $productId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO inventory (product_id, sku, quantity, reserved_quantity, low_stock_threshold) VALUES (?, ?, ?, 0, ?)');
        $stmt->execute([$productId, $sku, $quantity, $lowStock]);

        $paths = upload_images('images', 'uploads/products', 8);
        if (!empty($paths)) {
            $sort = 1;
            foreach ($paths as $idx => $path) {
                $isPrimary = ($idx === 0) ? 1 : 0;
                $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order, is_primary) VALUES (?, ?, ?, ?)')
                    ->execute([$productId, $path, $sort, $isPrimary]);
                $sort++;
            }
        }

        $pdo->commit();
        set_flash('success', 'Product created successfully.');
        redirect(url_for('admin/products.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        set_flash('error', 'Failed to create product.');
        redirect(url_for('admin/product_create.php'));
    }
}

admin_header('Add Product');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-0">Add Product</h1>
  <a class="btn btn-outline-dark" href="<?php echo e(url_for('admin/products.php')); ?>">Back</a>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="<?php echo e(url_for('admin/product_create.php')); ?>" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>

      <div class="row g-3">
        <div class="col-lg-8">
          <label class="form-label">Product Name</label>
          <input class="form-control" name="name" value="<?php echo e($name); ?>" required>
        </div>

        <div class="col-lg-4">
          <label class="form-label">Category</label>
          <div class="input-group">
            <select class="form-select" name="category_id" required id="categorySelect">
              <?php foreach ($categories as $c): ?>
                <option value="<?php echo e((string)$c['id']); ?>" <?php echo ((int)$categoryId === (int)$c['id']) ? 'selected' : ''; ?>><?php echo e((string)$c['name']); ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-dark" type="button" id="addCategoryBtn">+ Add</button>
          </div>
        </div>

        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="4"><?php echo e($description); ?></textarea>
        </div>

        <div class="col-md-4">
          <label class="form-label">Price (₹)</label>
          <input class="form-control" name="price" value="<?php echo e($price); ?>" inputmode="decimal" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Discount %</label>
          <input class="form-control" name="discount_percent" value="<?php echo e($discountPercent); ?>" inputmode="decimal">
        </div>

        <div class="col-md-4">
          <label class="form-label">SKU (auto-generated)</label>
          <input class="form-control" name="sku" id="sku" value="<?php echo e($sku); ?>" readonly required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Stock Quantity</label>
          <input class="form-control" type="number" name="quantity" value="<?php echo e((string)$quantity); ?>" min="0" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Low Stock Threshold</label>
          <input class="form-control" type="number" name="low_stock_threshold" value="<?php echo e((string)$lowStock); ?>" min="0" required>
        </div>

        <div class="col-md-4 d-flex align-items-end">
          <div class="form-check me-3">
            <input class="form-check-input" type="checkbox" id="featured" name="is_featured" value="1" <?php echo $isFeatured ? 'checked' : ''; ?>>
            <label class="form-check-label" for="featured">Featured</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="active" name="is_active" value="1" <?php echo $isActive ? 'checked' : ''; ?>>
            <label class="form-check-label" for="active">Active</label>
          </div>
        </div>

        <div class="col-12">
          <label class="form-label">Product Images (JPG/PNG/WebP)</label>
          <input class="form-control" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
          <div class="form-text">First uploaded image will be used as primary.</div>
        </div>

        <div class="col-12">
          <button class="btn btn-dark" type="submit">Create Product</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add New Category</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addCategoryForm">
        <div class="modal-body">
          <?php echo csrf_field(); ?>
          <label class="form-label">Category Name</label>
          <input class="form-control" name="name" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-dark">Add Category</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function generateSku() {
    const name = document.querySelector('input[name="name"]').value.trim();
    const catSelect = document.getElementById('categorySelect');
    const catText = catSelect.options[catSelect.selectedIndex]?.text || '';
    if (!name) return;
    const namePart = name.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 6);
    const catPart = catText.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 3);
    const rand = Math.random().toString(36).slice(2, 5).toUpperCase();
    const sku = (catPart + '-' + namePart + '-' + rand).replace(/-+/g, '-').replace(/^-|-$/g, '');
    document.getElementById('sku').value = sku;
}
document.querySelector('input[name="name"]').addEventListener('input', generateSku);
document.getElementById('categorySelect').addEventListener('change', generateSku);
document.getElementById('addCategoryBtn').addEventListener('click', function () {
    new bootstrap.Modal(document.getElementById('addCategoryModal')).show();
});
document.getElementById('addCategoryForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const fd = new FormData(this);
  const res = await fetch('<?php echo e(url_for('admin/category_add_ajax.php')); ?>', {method: 'POST', body: fd});
    const out = await res.json();
    if (out.id) {
        const sel = document.getElementById('categorySelect');
        const opt = new Option(out.name, out.id, true, true);
        sel.add(opt);
        bootstrap.Modal.getInstance(document.getElementById('addCategoryModal')).hide();
        this.reset();
        generateSku();
    } else {
        alert(out.error || 'Failed');
    }
});
</script>

<?php
admin_footer();
