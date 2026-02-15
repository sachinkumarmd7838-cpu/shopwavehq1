<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';

require_user_login();

$pdo = Database::pdo();
$userId = current_user_id();

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 30);
    $cartId = post_int('cart_id');

    if ($cartId <= 0) {
        set_flash('error', 'Invalid cart item.');
        redirect('cart.php');
    }

    $itemStmt = $pdo->prepare('SELECT c.id, c.product_id FROM cart c WHERE c.id = ? AND c.user_id = ? LIMIT 1');
    $itemStmt->execute([$cartId, $userId]);
    $item = $itemStmt->fetch();

    if (!$item) {
        set_flash('error', 'Cart item not found.');
        redirect('cart.php');
    }

    if ($action === 'remove') {
        $pdo->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?')->execute([$cartId, $userId]);
        set_flash('success', 'Item removed from cart.');
        redirect('cart.php');
    }

    if ($action === 'inc' || $action === 'dec') {
        $invStmt = $pdo->prepare('SELECT quantity FROM inventory WHERE product_id = ? LIMIT 1');
        $invStmt->execute([(int)$item['product_id']]);
        $inv = $invStmt->fetch();
        $available = (int)($inv['quantity'] ?? 0);

        if ($available <= 0) {
            set_flash('error', 'This product is out of stock.');
            redirect('cart.php');
        }

        $qtyStmt = $pdo->prepare('SELECT quantity FROM cart WHERE id = ? AND user_id = ? LIMIT 1');
        $qtyStmt->execute([$cartId, $userId]);
        $current = (int)($qtyStmt->fetch()['quantity'] ?? 1);

        $next = $current;
        if ($action === 'inc') {
            $next = $current + 1;
        }
        if ($action === 'dec') {
            $next = $current - 1;
        }

        if ($next < 1) {
            $next = 1;
        }

        if ($next > $available) {
            $next = $available;
        }

        $pdo->prepare('UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?')->execute([$next, $cartId, $userId]);
        redirect('cart.php');
    }

    if ($action === 'update') {
        $qty = post_int('quantity', 1);
        if ($qty < 1) {
            $qty = 1;
        }

        $invStmt = $pdo->prepare('SELECT quantity FROM inventory WHERE product_id = ? LIMIT 1');
        $invStmt->execute([(int)$item['product_id']]);
        $inv = $invStmt->fetch();
        $available = (int)($inv['quantity'] ?? 0);

        if ($available <= 0) {
            set_flash('error', 'This product is out of stock.');
            redirect('cart.php');
        }

        if ($qty > $available) {
            $qty = $available;
        }

        $pdo->prepare('UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?')->execute([$qty, $cartId, $userId]);
        set_flash('success', 'Cart updated.');
        redirect('cart.php');
    }

    set_flash('error', 'Invalid action.');
    redirect('cart.php');
}

$stmt = $pdo->prepare(
    "SELECT c.id AS cart_id, c.quantity AS cart_qty,
            p.id AS product_id, p.name, p.slug, p.price, p.discount_percent, p.is_active,
            i.quantity AS stock_qty,
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
     FROM cart c
     INNER JOIN products p ON p.id = c.product_id
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE c.user_id = ?
     ORDER BY c.id DESC"
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

$subtotal = 0.0;
$discountTotal = 0.0;
$total = 0.0;

foreach ($items as $it) {
    $price = (float)$it['price'];
    $disc = (float)$it['discount_percent'];
    $qty = (int)$it['cart_qty'];

    $final = $price;
    if ($disc > 0) {
        $final = $price - ($price * $disc / 100);
    }

    $subtotal += ($price * $qty);
    $discountTotal += (($price - $final) * $qty);
    $total += ($final * $qty);
}

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

user_header('Cart');
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert-success"><?php echo e($flashSuccess); ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
  <div class="alert alert-danger"><?php echo e($flashError); ?></div>
<?php endif; ?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Your Cart</h1>
    <div class="text-muted">Review items and proceed to checkout.</div>
  </div>
  <a class="btn btn-outline-dark" href="index.php">Continue shopping</a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body">
        <?php if (empty($items)): ?>
          <div class="alert alert-info mb-0">Your cart is empty.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>Item</th>
                  <th class="text-end">Price</th>
                  <th style="width:160px;">Qty</th>
                  <th class="text-end">Line Total</th>
                  <th class="text-end">Remove</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $it): ?>
                  <?php
                    $price = (float)$it['price'];
                    $disc = (float)$it['discount_percent'];
                    $final = $price;
                    if ($disc > 0) {
                        $final = $price - ($price * $disc / 100);
                    }
                    $qty = (int)$it['cart_qty'];
                    $line = $final * $qty;
                    $stock = (int)($it['stock_qty'] ?? 0);
                  ?>
                  <tr>
                    <td>
                      <div class="d-flex gap-3 align-items-center">
                        <?php if (!empty($it['primary_image'])): ?>
                          <img src="../<?php echo e((string)$it['primary_image']); ?>" alt="" style="width:72px;height:56px;object-fit:cover;border-radius:12px;" class="shadow-sm">
                        <?php else: ?>
                          <div style="width:72px;height:56px;background:#e5e7eb;border-radius:12px;"></div>
                        <?php endif; ?>
                        <div>
                          <div class="fw-semibold"><a class="text-decoration-none text-dark" href="product.php?slug=<?php echo e(urlencode((string)$it['slug'])); ?>"><?php echo e((string)$it['name']); ?></a></div>
                          <?php if ((int)$it['is_active'] !== 1): ?>
                            <div class="text-danger small">This product is inactive.</div>
                          <?php endif; ?>
                          <?php if ($stock <= 0): ?>
                            <div class="text-danger small">Out of stock</div>
                          <?php elseif ($qty > $stock): ?>
                            <div class="text-warning small">Only <?php echo e((string)$stock); ?> available</div>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td class="text-end">
                      <div class="fw-semibold">₹<?php echo e(number_format($final, 2)); ?></div>
                      <?php if ($disc > 0): ?>
                        <div class="text-muted small text-decoration-line-through">₹<?php echo e(number_format($price, 2)); ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <form method="post" action="cart.php">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="dec">
                          <input type="hidden" name="cart_id" value="<?php echo e((string)$it['cart_id']); ?>">
                          <button class="btn btn-outline-dark btn-sm" type="submit">-</button>
                        </form>

                        <div class="px-2 py-1 border rounded-3 bg-white" style="min-width:42px;text-align:center;">
                          <?php echo e((string)$qty); ?>
                        </div>

                        <form method="post" action="cart.php">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="inc">
                          <input type="hidden" name="cart_id" value="<?php echo e((string)$it['cart_id']); ?>">
                          <button class="btn btn-outline-dark btn-sm" type="submit" <?php echo ($stock > 0 && $qty >= $stock) ? 'disabled' : ''; ?>>+</button>
                        </form>

                        <form method="post" action="cart.php" class="d-flex gap-2 ms-2">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="update">
                          <input type="hidden" name="cart_id" value="<?php echo e((string)$it['cart_id']); ?>">
                          <input class="form-control form-control-sm" type="number" name="quantity" min="1" value="<?php echo e((string)$qty); ?>" style="width:84px;">
                          <button class="btn btn-outline-dark btn-sm" type="submit">Set</button>
                        </form>
                      </div>
                    </td>
                    <td class="text-end fw-semibold">₹<?php echo e(number_format($line, 2)); ?></td>
                    <td class="text-end">
                      <form method="post" action="cart.php" onsubmit="return confirm('Remove this item?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="cart_id" value="<?php echo e((string)$it['cart_id']); ?>">
                        <button class="btn btn-outline-danger btn-sm" type="submit">Remove</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body">
        <h2 class="h6">Summary</h2>
        <div class="d-flex justify-content-between mt-2">
          <div class="text-muted">Subtotal</div>
          <div class="fw-semibold">₹<?php echo e(number_format($subtotal, 2)); ?></div>
        </div>
        <div class="d-flex justify-content-between mt-2">
          <div class="text-muted">Discount</div>
          <div class="fw-semibold">- ₹<?php echo e(number_format($discountTotal, 2)); ?></div>
        </div>
        <hr>
        <div class="d-flex justify-content-between">
          <div class="fw-semibold">Total</div>
          <div class="fw-semibold">₹<?php echo e(number_format($total, 2)); ?></div>
        </div>

        <a class="btn btn-dark w-100 mt-3 <?php echo empty($items) ? 'disabled' : ''; ?>" href="checkout.php">Proceed to Checkout</a>
        <div class="text-muted small mt-2">Payments (COD/Card/UPI) will be added next.</div>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
