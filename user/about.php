<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

user_header('About');
?>

<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="card shadow-sm" style="border-radius:16px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-2">About <?php echo e(APP_NAME); ?></h1>
        <div class="text-muted mb-4">Your trusted online shopping destination for quality products and exceptional service.</div>

        <div class="row g-4 mb-4">
          <div class="col-md-6">
            <h5 class="fw-semibold mb-2">Our Mission</h5>
            <p class="text-muted">To provide customers with a seamless shopping experience, offering quality products at competitive prices with reliable delivery and excellent customer support.</p>
          </div>
          <div class="col-md-6">
            <h5 class="fw-semibold mb-2">Contact Us</h5>
            <div class="text-muted">
              <div>Email: <?php echo e(CONTACT_EMAIL); ?></div>
              <div>Phone: +91-XXXXXXXXXX</div>
              <div>Address: 123 Shopping Street, Market Area, City - 123456</div>
            </div>
          </div>
        </div>

        <hr>

        <!-- Return Policy -->
        <div class="mb-4">
          <h5 class="fw-semibold mb-3">🔄 Return & Refund Policy</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <h6 class="text-muted">7-Day Return Window</h6>
              <p class="small text-muted">You can return any product within 7 days from the date of delivery. The product must be unused, in original packaging, and with all tags intact.</p>
            </div>
            <div class="col-md-6">
              <h6 class="text-muted">Refund Process</h6>
              <p class="small text-muted">Once we receive the returned item, our team will inspect it within 2-3 business days. Approved refunds will be processed to your original payment method within 5-7 business days.</p>
            </div>
          </div>
        </div>

        <!-- Cancellation Policy -->
        <div class="mb-4">
          <h5 class="fw-semibold mb-3">❌ Order Cancellation Policy</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <h6 class="text-muted">Before Shipment</h6>
              <p class="small text-muted">Orders can be cancelled anytime before they are shipped. Full refund will be processed immediately to your original payment method.</p>
            </div>
            <div class="col-md-6">
              <h6 class="text-muted">After Shipment</h6>
              <p class="small text-muted">Once shipped, orders cannot be cancelled. You will need to return the product after delivery using our standard return policy.</p>
            </div>
          </div>
        </div>

        <!-- Shipping Policy -->
        <div class="mb-4">
          <h5 class="fw-semibold mb-3">📦 Shipping & Delivery Policy</h5>
          <div class="row g-3">
            <div class="col-md-4">
              <h6 class="text-muted">Standard Delivery</h6>
              <p class="small text-muted">5-7 business days<br>Free shipping on orders above ₹499</p>
            </div>
            <div class="col-md-4">
              <h6 class="text-muted">Express Delivery</h6>
              <p class="small text-muted">2-3 business days<br>₹99 extra charge</p>
            </div>
            <div class="col-md-4">
              <h6 class="text-muted">Same Day Delivery</h6>
              <p class="small text-muted">Available in select cities<br>₹199 extra charge</p>
            </div>
          </div>
        </div>

        <!-- Payment Security -->
        <div class="mb-4">
          <h5 class="fw-semibold mb-3">🔒 Payment & Security</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <h6 class="text-muted">Secure Payments</h6>
              <p class="small text-muted">We accept Cash on Delivery (COD) and Razorpay for online payments. All transactions are encrypted and secure.</p>
            </div>
            <div class="col-md-6">
              <h6 class="text-muted">Data Protection</h6>
              <p class="small text-muted">Your personal and payment information is protected with industry-standard encryption and never shared with third parties.</p>
            </div>
          </div>
        </div>

        <!-- Terms -->
        <div class="mb-4">
          <h5 class="fw-semibold mb-3">📋 Terms of Service</h5>
          <ul class="small text-muted">
            <li>Prices are subject to change without prior notice</li>
            <li>Product colors may vary slightly due to photographic lighting sources</li>
            <li>We reserve the right to refuse or cancel any order for any reason</li>
            <li>All disputes are subject to the jurisdiction of courts in [Your City]</li>
          </ul>
        </div>

        <hr>
        <div class="text-center">
          <a class="btn btn-dark me-2" href="index.php">Continue Shopping</a>
          <a class="btn btn-outline-dark" href="contact.php">Contact Support</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
user_footer();
