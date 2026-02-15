<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = Database::pdo();

$q = get_string('q', 200);
$where = ['p.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.slug LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.slug, p.price, p.discount_percent,
            i.quantity,
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN inventory i ON i.product_id = p.id
     {$whereSql}
     ORDER BY p.is_featured DESC, p.id DESC
     LIMIT 48"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

user_header('Products');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-1">All Products</h1>
  <div class="text-muted"><?php echo e((string)count($products)); ?> items</div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-body">
    <form method="get" action="products.php" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Search Products</label>
        <input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="Search products...">
      </div>
      <div class="col-md-3">
        <button class="btn btn-dark w-100" type="submit">Search</button>
      </div>
      <div class="col-md-3">
        <a class="btn btn-outline-secondary w-100" href="products.php">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($products as $p): ?>
    <?php
      $price = (float)$p['price'];
      $disc = (float)$p['discount_percent'];
      $final = $price;
      if ($disc > 0) {
          $final = $price - ($price * $disc / 100);
      }
      $qty = (int)($p['quantity'] ?? 0);
    ?>
    <div class="col-6 col-md-4 col-lg-3">
      <div class="card product-card shadow-sm h-100">
        <a href="product.php?slug=<?php echo e(urlencode((string)$p['slug'])); ?>" class="text-decoration-none">
          <?php if (!empty($p['primary_image'])): ?>
            <img src="../<?php echo e((string)$p['primary_image']); ?>" class="product-img" alt="" style="width:100%;aspect-ratio:1/1;object-fit:cover;background:#e5e7eb;border-radius:12px 12px 0 0;">
          <?php else: ?>
            <div class="product-img" style="width:100%;aspect-ratio:1/1;object-fit:cover;background:#e5e7eb;border-radius:12px 12px 0 0;"></div>
          <?php endif; ?>
        </a>

        <div class="card-body">
          <div class="card-title">
            <a class="text-decoration-none text-dark" href="product.php?slug=<?php echo e(urlencode((string)$p['slug'])); ?>"><?php echo e((string)$p['name']); ?></a>
          </div>
          <div class="price">
            ₹<?php echo e(number_format($final, 2)); ?>
            <?php if ($disc > 0): ?>
              <span class="text-muted text-decoration-line-through ms-1">₹<?php echo e(number_format($price, 2)); ?></span>
              <span class="badge text-bg-success ms-1"><?php echo e(number_format($disc, 0)); ?>% OFF</span>
            <?php endif; ?>
          </div>

          <div class="mt-2">
            <?php if ($qty <= 0): ?>
              <span class="badge text-bg-danger">Out of stock</span>
            <?php else: ?>
              <span class="badge text-bg-success">In stock</span>
            <?php endif; ?>
          </div>

          <a class="btn btn-dark btn-sm w-100 mt-2" href="product.php?slug=<?php echo e(urlencode((string)$p['slug'])); ?>">View</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (empty($products)): ?>
    <div class="col-12">
      <div class="alert alert-info">No products found.</div>
    </div>
  <?php endif; ?>
</div>

<?php
user_footer();
