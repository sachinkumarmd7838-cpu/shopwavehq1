<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = Database::pdo();

$slug = get_string('slug', 220);
if ($slug === '') {
    http_response_code(404);
    exit('Not found');
}

$catStmt = $pdo->prepare('SELECT id, name FROM categories WHERE slug = ? AND is_active = 1 LIMIT 1');
$catStmt->execute([$slug]);
$category = $catStmt->fetch();

if (!$category) {
    http_response_code(404);
    exit('Not found');
}

$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.slug, p.price, p.discount_percent,
            i.quantity,
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE p.is_active = 1 AND p.category_id = ?
     ORDER BY p.is_featured DESC, p.id DESC"
);
$stmt->execute([(int)$category['id']]);
$products = $stmt->fetchAll();

user_header((string)$category['name']);
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1"><?php echo e((string)$category['name']); ?></h1>
    <div class="text-muted"><?php echo e((string)count($products)); ?> products</div>
  </div>
  <a class="btn btn-outline-dark" href="categories.php">All Categories</a>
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
      <div class="alert alert-info">No products found in this category.</div>
    </div>
  <?php endif; ?>
</div>

<?php
user_footer();
