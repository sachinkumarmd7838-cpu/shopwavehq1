<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = Database::pdo();

$slug = get_string('slug', 220);
if ($slug === '') {
    http_response_code(404);
    exit('Not found');
}

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, i.quantity
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE p.slug = ? AND p.is_active = 1
     LIMIT 1"
);
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Not found');
}

$imgStmt = $pdo->prepare('SELECT id, image_path, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
$imgStmt->execute([(int)$product['id']]);
$images = $imgStmt->fetchAll();

$price = (float)$product['price'];
$disc = (float)$product['discount_percent'];
$final = $price;
if ($disc > 0) {
    $final = $price - ($price * $disc / 100);
}

$qtyAvailable = (int)($product['quantity'] ?? 0);

if (is_post()) {
    csrf_verify();

    require_user_login();

    $action = post_string('action', 30);
    if ($action !== 'add_to_cart') {
        set_flash('error', 'Invalid action.');
        redirect('product.php?slug=' . urlencode($slug));
    }

    $qty = post_int('quantity', 1);
    if ($qty < 1) {
        $qty = 1;
    }

    if ($qtyAvailable <= 0) {
        set_flash('error', 'This product is out of stock.');
        redirect('product.php?slug=' . urlencode($slug));
    }

    if ($qty > $qtyAvailable) {
        $qty = $qtyAvailable;
    }

    $userId = current_user_id();
    $productId = (int)$product['id'];

    $pdo->prepare(
        'INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), 999)'
    )->execute([$userId, $productId, $qty]);

    set_flash('success', 'Added to cart.');
    redirect('cart.php');
}

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

user_header((string)$product['name']);
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert-success"><?php echo e($flashSuccess); ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
  <div class="alert alert-danger"><?php echo e($flashError); ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card shadow-sm" style="border-radius:16px; overflow:hidden;">
      <?php if (!empty($images)): ?>
        <img src="../<?php echo e((string)$images[0]['image_path']); ?>" class="w-100" style="height:420px;object-fit:cover;" alt="">
      <?php else: ?>
        <div style="height:420px;background:#e5e7eb;"></div>
      <?php endif; ?>
    </div>

    <?php if (count($images) > 1): ?>
      <div class="d-flex gap-2 mt-2 flex-wrap">
        <?php foreach ($images as $img): ?>
          <img src="../<?php echo e((string)$img['image_path']); ?>" alt="" style="width:84px;height:64px;object-fit:cover;border-radius:10px;cursor:pointer;" class="shadow-sm thumbnail" data-main="../<?php echo e((string)$img['image_path']); ?>">
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-6">
    <div class="d-flex align-items-start justify-content-between">
      <div>
        <h1 class="h3 mb-1"><?php echo e((string)$product['name']); ?></h1>
        <div class="text-muted">Category: <?php echo e((string)$product['category_name']); ?></div>
      </div>
      <?php if ($qtyAvailable <= 0): ?>
        <span class="badge text-bg-danger">Out of stock</span>
      <?php else: ?>
        <span class="badge text-bg-success">In stock</span>
      <?php endif; ?>
    </div>

    <div class="mt-3">
      <span class="fs-3 fw-semibold">₹<?php echo e(number_format($final, 2)); ?></span>
      <?php if ($disc > 0): ?>
        <span class="text-muted text-decoration-line-through ms-2">₹<?php echo e(number_format($price, 2)); ?></span>
        <span class="badge text-bg-success ms-2"><?php echo e(number_format($disc, 0)); ?>% OFF</span>
      <?php endif; ?>
    </div>

    <?php if (!empty($product['description'])): ?>
      <div class="mt-3">
        <div class="fw-semibold mb-1">Description</div>
        <div class="text-muted" style="white-space:pre-line;"><?php echo e((string)$product['description']); ?></div>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm mt-4" style="border-radius:16px;">
      <div class="card-body">
        <?php if (!user_is_logged_in()): ?>
          <div class="alert alert-warning mb-2">Please login to add items to your cart.</div>
          <?php $currentUri = $_SERVER['REQUEST_URI'] ?? ('product.php?slug=' . $slug); ?>
          <a class="btn btn-dark w-100" href="login.php?return_to=<?php echo urlencode((string)$currentUri); ?>">Login</a>
        <?php else: ?>
          <form method="post" action="product.php?slug=<?php echo e(urlencode($slug)); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_to_cart">
            <div class="row g-2 align-items-end">
              <div class="col-4">
                <label class="form-label">Qty</label>
                <input class="form-control" type="number" name="quantity" value="1" min="1" max="<?php echo e((string)max(1, $qtyAvailable)); ?>">
              </div>
              <div class="col-8">
                <button class="btn btn-dark w-100" type="submit" <?php echo $qtyAvailable <= 0 ? 'disabled' : ''; ?>>Add to Cart</button>
              </div>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <a class="btn btn-outline-dark w-100 mt-3" href="index.php">Back to products</a>
  </div>
</div>

<script>
document.querySelectorAll('.thumbnail').forEach(thumb => {
    thumb.addEventListener('click', function () {
        const mainImg = this.closest('.col-lg-6').querySelector('.card img');
        if (mainImg) {
            mainImg.src = this.dataset.main;
        }
    });
});
</script>

<?php
user_footer();
