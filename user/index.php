<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = Database::pdo();

$q = get_string('q', 200);

$categories = $pdo->query('SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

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
    "SELECT p.id, p.name, p.slug, p.price, p.discount_percent, p.is_featured,
            i.quantity,
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN inventory i ON i.product_id = p.id
     {$whereSql}
     ORDER BY p.is_featured DESC, p.id DESC
     LIMIT 24"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

user_header('Home');
?>

<div class="hero p-4 p-md-5 mb-4 shadow-sm text-center">
  <h1 class="display-6 fw-semibold mb-2">Shop smarter with <?php echo e(APP_NAME); ?></h1>
  <p class="mb-3" style="color:rgba(255,255,255,.8)">Featured products, fast checkout, and a clean shopping experience.</p>
  
  <form method="get" action="index.php" class="row g-2 justify-content-center">
    <div class="col-md-6">
      <input class="form-control form-control-lg" name="q" value="<?php echo e($q); ?>" placeholder="Search products...">
    </div>
    <div class="col-md-3">
      <button class="btn btn-dark btn-lg w-100" type="submit">Search</button>
    </div>
  </form>
</div>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="h5 mb-0"><?php echo $q !== '' ? 'Search Results' : 'Featured & Latest Products'; ?></h2>
  <div class="text-muted small"><?php echo e((string)count($products)); ?> items</div>
</div>

<div class="row g-4">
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
    <div class="col-md-6 col-lg-4">
      <div class="card product-card shadow-sm h-100">
        <a href="product.php?slug=<?php echo e(urlencode((string)$p['slug'])); ?>" class="text-decoration-none">
          <?php if (!empty($p['primary_image'])): ?>
            <img src="../<?php echo e((string)$p['primary_image']); ?>" class="product-img" alt="">
          <?php else: ?>
            <div class="product-img"></div>
          <?php endif; ?>
        </a>

        <div class="card-body">
          <div class="fw-semibold" style="line-height:1.2;">
            <a class="text-decoration-none text-dark" href="product.php?slug=<?php echo e(urlencode((string)$p['slug'])); ?>"><?php echo e((string)$p['name']); ?></a>
          </div>
          <div class="mt-2">
            <span class="fw-semibold">₹<?php echo e(number_format($final, 2)); ?></span>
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

          <a class="btn btn-dark btn-sm w-100 mt-3" href="product.php?slug=<?php echo e(urlencode((string)$p['slug'])); ?>">View Product</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (empty($products)): ?>
    <div class="col-12">
      <div class="alert alert-info">No products found. Add products from the Admin Panel.</div>
    </div>
  <?php endif; ?>
</div>

<?php
user_footer();
