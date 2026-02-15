<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/razorpay.php';

require_user_login();

$pdo = Database::pdo();
$userId = current_user_id();

$userStmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$userId]);
$user = $userStmt->fetch() ?: ['name' => '', 'email' => '', 'phone' => ''];
$userName = (string)($user['name'] ?? '');
$userEmail = (string)($user['email'] ?? '');
$userPhone = (string)($user['phone'] ?? '');

$addressesStmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$addressesStmt->execute([$userId]);
$addresses = $addressesStmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT c.id AS cart_id, c.quantity AS cart_qty,
            p.id AS product_id, p.name, p.slug, p.price, p.discount_percent,
            i.quantity AS stock_qty
     FROM cart c
     INNER JOIN products p ON p.id = c.product_id
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE c.user_id = ?
     ORDER BY c.id DESC"
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

if (empty($items)) {
    set_flash('error', 'Your cart is empty.');
    redirect('cart.php');
}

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

function generate_order_number(): string
{
    $date = date('Ymd');
    $rand = strtoupper(bin2hex(random_bytes(3)));
    return 'SWHQ-' . $date . '-' . $rand;
}

if (is_post()) {
    csrf_verify();

    $action = post_string('action', 30);
    if ($action !== 'place_order') {
        set_flash('error', 'Invalid action.');
        redirect('checkout.php');
    }

    $addressId = post_int('address_id');

    $paymentMethod = post_string('payment_method', 10);
    $allowedMethods = ['COD', 'RAZORPAY'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        set_flash('error', 'Please select a payment method.');
        redirect('checkout.php');
    }

    $razorpayOrderId = post_string('razorpay_order_id', 100);
    $razorpayPaymentId = post_string('razorpay_payment_id', 100);
    $razorpaySignature = post_string('razorpay_signature', 200);

    $newFullName = post_string('full_name', 120);
    $newPhone = post_string('phone', 30);
    $newLine1 = post_string('line1', 190);
    $newLine2 = post_string('line2', 190);
    $newCity = post_string('city', 120);
    $newState = post_string('state', 120);
    $newPostal = post_string('postal_code', 20);
    $newCountry = post_string('country', 120);
    if ($newCountry === '') {
        $newCountry = 'India';
    }

    $paymentStatus = 'Pending';
    $orderStatus = 'Pending';
    $provider = 'DEMO';
    $providerRef = null;
    $meta = null;

    if ($paymentMethod === 'COD') {
        $paymentStatus = 'Pending';
    }

    if ($paymentMethod === 'RAZORPAY') {
        if ($razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            set_flash('error', 'Razorpay payment details missing.');
            redirect('checkout.php');
        }
        if (!razorpay_verify_signature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
            set_flash('error', 'Razorpay payment verification failed.');
            redirect('checkout.php');
        }
        $paymentStatus = 'Paid';
        $provider = 'RAZORPAY';
        $providerRef = $razorpayPaymentId;
        $meta = ['razorpay_order_id' => $razorpayOrderId, 'razorpay_payment_id' => $razorpayPaymentId, 'razorpay_signature' => $razorpaySignature];
    }

    $shouldReduceStockAndClearCart = ($paymentStatus !== 'Failed');
    if ($paymentStatus === 'Failed') {
        $orderStatus = 'Cancelled';
    }

    try {
        $pdo->beginTransaction();

        // Resolve address: either select existing or create a new one
        if ($addressId > 0) {
            $addrCheck = $pdo->prepare('SELECT id FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
            $addrCheck->execute([$addressId, $userId]);
            if (!$addrCheck->fetch()) {
                throw new RuntimeException('Invalid address selection');
            }
        } else {
            if ($newFullName === '' || $newPhone === '' || $newLine1 === '' || $newCity === '' || $newState === '' || $newPostal === '') {
                throw new RuntimeException('Please fill shipping address fields.');
            }

            $insAddr = $pdo->prepare('INSERT INTO addresses (user_id, label, full_name, phone, line1, line2, city, state, postal_code, country, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insAddr->execute([
                $userId,
                'Checkout',
                $newFullName,
                $newPhone,
                $newLine1,
                $newLine2 !== '' ? $newLine2 : null,
                $newCity,
                $newState,
                $newPostal,
                $newCountry,
                0,
            ]);
            $addressId = (int)$pdo->lastInsertId();
        }

        // Re-fetch cart with lock-like stock check
        $cartStmt = $pdo->prepare(
            "SELECT c.id AS cart_id, c.quantity AS cart_qty,
                    p.id AS product_id, p.name, p.price, p.discount_percent, p.is_active,
                    i.quantity AS stock_qty
             FROM cart c
             INNER JOIN products p ON p.id = c.product_id
             LEFT JOIN inventory i ON i.product_id = p.id
             WHERE c.user_id = ?
             ORDER BY c.id DESC"
        );
        $cartStmt->execute([$userId]);
        $cartItems = $cartStmt->fetchAll();

        if (empty($cartItems)) {
            throw new RuntimeException('Your cart is empty.');
        }

        $subtotalAmount = 0.0;
        $discountAmount = 0.0;
        $totalAmount = 0.0;

        foreach ($cartItems as $ci) {
            if ((int)$ci['is_active'] !== 1) {
                throw new RuntimeException('One of the products in your cart is inactive.');
            }

            $available = (int)($ci['stock_qty'] ?? 0);
            $qty = (int)$ci['cart_qty'];
            if ($qty <= 0) {
                throw new RuntimeException('Invalid cart quantity.');
            }
            if ($available <= 0) {
                throw new RuntimeException('One of the products is out of stock.');
            }
            if ($qty > $available && $shouldReduceStockAndClearCart) {
                throw new RuntimeException('Some items exceed available stock. Please update your cart.');
            }

            $price = (float)$ci['price'];
            $disc = (float)$ci['discount_percent'];
            $final = $price;
            if ($disc > 0) {
                $final = $price - ($price * $disc / 100);
            }

            $subtotalAmount += ($price * $qty);
            $discountAmount += (($price - $final) * $qty);
            $totalAmount += ($final * $qty);
        }

        $orderNumber = generate_order_number();
        $insOrder = $pdo->prepare('INSERT INTO orders (order_number, user_id, address_id, status, subtotal_amount, discount_amount, shipping_amount, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, ?)');
        $insOrder->execute([
            $orderNumber,
            $userId,
            $addressId,
            $orderStatus,
            number_format($subtotalAmount, 2, '.', ''),
            number_format($discountAmount, 2, '.', ''),
            number_format($totalAmount, 2, '.', ''),
            $paymentStatus === 'Failed' ? 'Payment failed (demo). Cart not cleared.' : null,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        // Order items
        foreach ($cartItems as $ci) {
            $qty = (int)$ci['cart_qty'];
            $price = (float)$ci['price'];
            $disc = (float)$ci['discount_percent'];
            $final = $price;
            if ($disc > 0) {
                $final = $price - ($price * $disc / 100);
            }
            $lineTotal = $final * $qty;

            $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, discount_percent, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $orderId,
                    (int)$ci['product_id'],
                    (string)$ci['name'],
                    number_format($price, 2, '.', ''),
                    number_format($disc, 2, '.', ''),
                    $qty,
                    number_format($lineTotal, 2, '.', ''),
                ]);
        }

        // Reduce stock (only if COD/Paid)
        if ($shouldReduceStockAndClearCart) {
            foreach ($cartItems as $ci) {
                $qty = (int)$ci['cart_qty'];
                $upd = $pdo->prepare('UPDATE inventory SET quantity = quantity - ? WHERE product_id = ? AND quantity >= ?');
                $upd->execute([$qty, (int)$ci['product_id'], $qty]);
                if ($upd->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed. Please retry checkout.');
                }
            }
        }

        // Payment record
        $paidAt = null;
        if ($paymentStatus === 'Paid') {
            $paidAt = date('Y-m-d H:i:s');
        }
        $pdo->prepare('INSERT INTO payments (order_id, user_id, method, status, amount, provider, provider_reference, meta_json, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $orderId,
                $userId,
                $paymentMethod,
                $paymentStatus,
                number_format($totalAmount, 2, '.', ''),
                $provider,
                $providerRef,
                $meta ? json_encode($meta, JSON_UNESCAPED_SLASHES) : null,
                $paidAt,
            ]);

        // Clear cart only when order is valid (COD/Paid)
        if ($shouldReduceStockAndClearCart) {
            $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$userId]);
        }

        $pdo->commit();

        if ($paymentStatus !== 'Failed') {
            try {
                notify_admin_order_placed($pdo, $orderId);
            } catch (Throwable $e) {
                // Do not block checkout if notification fails
            }

            try {
                notify_user_order_confirmed($pdo, $orderId);
            } catch (Throwable $e) {
                // Do not block checkout if sms fails
            }
        }

        if ($paymentStatus === 'Failed') {
            set_flash('error', 'Payment failed (demo). Your cart is still available. Please try again.');
            redirect('cart.php');
        }

        redirect('order_success.php?order_number=' . urlencode($orderNumber));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Checkout failed: ' . $e->getMessage());
        redirect('checkout.php');
    }
}

$flashError = get_flash('error');

user_header('Checkout');
?>

<?php if ($flashError): ?>
  <div class="alert alert-danger"><?php echo e($flashError); ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body">
        <h1 class="h4 mb-1">Checkout</h1>
        <div class="text-muted">Choose shipping address and payment method.</div>

        <form method="post" action="checkout.php" class="mt-3">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="place_order">

          <div class="mb-3">
            <div class="fw-semibold mb-2">Shipping Address</div>

            <div class="mb-2 p-3 border rounded-3 bg-white">
              <div class="fw-semibold">Contact</div>
              <div class="text-muted small">Name: <?php echo e($userName); ?></div>
              <div class="text-muted small">Email: <?php echo e($userEmail); ?></div>
              <div class="text-muted small">Phone: <?php echo e($userPhone); ?></div>
            </div>

            <?php if (!empty($addresses)): ?>
              <div class="vstack gap-2">
                <?php foreach ($addresses as $a): ?>
                  <label class="border rounded-3 p-3 bg-white" style="cursor:pointer;">
                    <div class="d-flex align-items-start gap-2">
                      <input class="form-check-input mt-1" type="radio" name="address_id" value="<?php echo e((string)$a['id']); ?>" <?php echo ((int)$a['is_default'] === 1) ? 'checked' : ''; ?>>
                      <div>
                        <div class="fw-semibold"><?php echo e((string)$a['full_name']); ?> <span class="text-muted">(<?php echo e((string)$a['phone']); ?>)</span></div>
                        <div class="text-muted small"><?php echo e((string)$a['line1']); ?><?php echo !empty($a['line2']) ? ', ' . e((string)$a['line2']) : ''; ?></div>
                        <div class="text-muted small"><?php echo e((string)$a['city']); ?>, <?php echo e((string)$a['state']); ?> <?php echo e((string)$a['postal_code']); ?></div>
                      </div>
                    </div>
                  </label>
                <?php endforeach; ?>
              </div>

              <div class="mt-3 p-3 border rounded-3">
                <div class="fw-semibold mb-2">Or add a new address (optional)</div>
                <div class="row g-2">
                  <div class="col-md-6"><input class="form-control" name="full_name" placeholder="Full name"></div>
                  <div class="col-md-6"><input class="form-control" name="phone" placeholder="Phone"></div>
                  <div class="col-12"><input class="form-control" name="line1" placeholder="Address line 1"></div>
                  <div class="col-12"><input class="form-control" name="line2" placeholder="Address line 2 (optional)"></div>
                  <div class="col-md-4"><input class="form-control" name="city" placeholder="City"></div>
                  <div class="col-md-4"><input class="form-control" name="state" placeholder="State"></div>
                  <div class="col-md-4"><input class="form-control" name="postal_code" placeholder="Postal code"></div>
                  <div class="col-md-6"><input class="form-control" name="country" placeholder="Country" value="India"></div>
                  <div class="col-md-6"><div class="text-muted small pt-2">If you fill this, the new address will be used only when you do not select an existing address.</div></div>
                </div>
              </div>
            <?php else: ?>
              <div class="alert alert-info">No saved address found. Please enter your shipping address below.</div>
              <div class="row g-2">
                <div class="col-md-6"><input class="form-control" name="full_name" placeholder="Full name" value="<?php echo e($userName); ?>" required></div>
                <div class="col-md-6"><input class="form-control" name="phone" placeholder="Phone" value="<?php echo e($userPhone); ?>" required></div>
                <div class="col-12"><input class="form-control" name="line1" placeholder="Address line 1" required></div>
                <div class="col-12"><input class="form-control" name="line2" placeholder="Address line 2 (optional)"></div>
                <div class="col-md-4"><input class="form-control" name="city" placeholder="City" required></div>
                <div class="col-md-4"><input class="form-control" name="state" placeholder="State" required></div>
                <div class="col-md-4"><input class="form-control" name="postal_code" placeholder="Postal code" required></div>
                <div class="col-md-6"><input class="form-control" name="country" placeholder="Country" value="India"></div>
              </div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <div class="fw-semibold mb-2">Payment Method</div>

            <div class="row g-2">
              <div class="col-md-4">
                <label class="border rounded-3 p-3 w-100" style="cursor:pointer;">
                  <div class="d-flex gap-2">
                    <input class="form-check-input mt-1" type="radio" name="payment_method" value="COD" checked>
                    <div>
                      <div class="fw-semibold">Cash on Delivery</div>
                      <div class="text-muted small">Payment status: Pending</div>
                    </div>
                  </div>
                </label>
              </div>

              <div class="col-md-6">
                <label class="border rounded-3 p-3 w-100" style="cursor:pointer;">
                  <div class="d-flex gap-2">
                    <input class="form-check-input mt-1" type="radio" name="payment_method" value="RAZORPAY">
                    <div>
                      <div class="fw-semibold">Razorpay (Online)</div>
                      <div class="text-muted small">Real payment gateway</div>
                    </div>
                  </div>
                </label>
              </div>
            </div>

            <div class="row g-2 mt-2">
              <div class="col-12">
                <div class="border rounded-3 p-3">
                  <div class="fw-semibold">Razorpay (Online)</div>
                  <div class="mt-2">
                    <div class="text-muted small">Pay securely via Razorpay. After payment, click the button below to complete verification.</div>
                    <button type="button" class="btn btn-dark btn-sm mt-2" id="razorpay-pay-btn">Pay with Razorpay</button>
                    <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
                    <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
                    <input type="hidden" name="razorpay_signature" id="razorpay_signature">
                  </div>
                </div>
              </div>
            </div>
                </div>
              </div>
            </div>
          </div>

          <button class="btn btn-dark w-100" type="submit">Place Order</button>
          <a class="btn btn-outline-dark w-100 mt-2" href="cart.php">Back to Cart</a>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body">
        <h2 class="h6">Order Summary</h2>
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
        <div class="text-muted small mt-2">COD: Payment pending. Card/UPI: Paid on success.</div>
      </div>
    </div>
  </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('razorpay-pay-btn').addEventListener('click', async function () {
    const totalAmount = <?php echo json_encode($total); ?>;
    const receipt = 'order-' + Date.now();

    try {
        const res = await fetch('razorpay_order_create.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({amount: totalAmount, receipt: receipt})
        });
        if (!res.ok) throw new Error('Failed to create Razorpay order');
        const order = await res.json();

        const options = {
            key: '<?php echo defined('RAZORPAY_KEY_ID') ? e(RAZORPAY_KEY_ID) : ''; ?>',
            amount: order.amount,
            currency: order.currency,
            name: '<?php echo e(APP_NAME); ?>',
            description: 'Order Payment',
            order_id: order.id,
            handler: function (response) {
                document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
                document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                document.getElementById('razorpay_signature').value = response.razorpay_signature;
                alert('Payment successful! Submitting order...');
                document.querySelector('form').submit();
            },
            modal: {
                ondismiss: function () {
                    alert('Payment cancelled. You can try again.');
                }
            }
        };
        const rzp = new Razorpay(options);
        rzp.open();
    } catch (e) {
        alert('Razorpay init error: ' + e.message);
    }
});
</script>

<?php
user_footer();
