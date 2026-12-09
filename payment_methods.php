<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php?redirect=cart.php');
    exit();
}

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

$config = include __DIR__ . '/config.php';
$paystackConfigured = !empty($config['paystack_secret']);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$customer = $_SESSION['checkout_customer'] ?? null;

$total = 0;
$itemCount = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
    $itemCount += $item['quantity'];
}

$pageTitle = 'Payment Method — WOW Shop';
$activeNav = 'cart';
include 'header.php';
?>

<main class="page-content">
    <div class="page-heading">
        <div>
            <h1>Select Payment Method</h1>
            <p class="catalog-subtitle">Choose how you would like to complete your order.</p>
        </div>
        <a href="cart.php" class="btn btn-secondary">← Back to Cart</a>
    </div>

    <div class="checkout-steps" aria-label="Checkout progress">
        <span class="step-pill is-done">1. Cart &amp; Delivery</span>
        <span aria-hidden="true">→</span>
        <span class="step-pill is-active">2. Payment Method</span>
        <span aria-hidden="true">→</span>
        <span class="step-pill">3. Confirmation</span>
    </div>

    <?php if (isset($_GET['error'])): ?>
        <div class="toast error" role="alert"><?= htmlspecialchars($_GET['error'], ENT_QUOTES); ?></div>
    <?php endif; ?>
    <?php if (!$paystackConfigured): ?>
        <div class="toast warning" role="status">
            <span>Paystack is not configured. Set <code>PAYSTACK_SECRET_KEY</code> to enable mobile money and card payments.</span>
        </div>
    <?php endif; ?>

    <div class="payment-grid">
        <section class="surface-card">
            <h2 class="payment-section-title">Available Payment Options</h2>

            <div class="payment-option-card">
                <div>
                    <h3>Cash on Delivery</h3>
                    <p>Pay in cash or mobile money when your package arrives at your doorstep.</p>
                </div>
                <form method="post" action="cart_action.php">
                    <input type="hidden" name="action" value="place_order">
                    <button type="submit" class="btn btn-primary">Confirm COD Order</button>
                </form>
            </div>

            <div class="payment-option-card">
                <div>
                    <h3>Pay by Card</h3>
                    <p>Pay securely through Paystack Checkout using your supported bank card.</p>
                </div>
                <form method="post" action="create_paystack_transaction.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES); ?>">
                    <input type="hidden" name="payment_channel" value="card">
                    <button type="submit" class="btn btn-secondary" <?= !$paystackConfigured ? 'disabled title="Configure PAYSTACK_SECRET_KEY to enable"' : ''; ?>>
                        Pay KES <?= number_format($total, 2); ?> by Card →
                    </button>
                </form>
            </div>

            <div class="payment-option-card">
                <div>
                    <h3>Pay with M-Pesa</h3>
                    <p>Receive an M-Pesa STK Push on your phone and approve it using your M-Pesa PIN.</p>
                </div>
                <form method="post" action="create_paystack_transaction.php" class="payment-mpesa-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES); ?>">
                    <input type="hidden" name="payment_channel" value="mpesa">
                    <label for="phone_number">M-Pesa phone number</label>
                    <input id="phone_number" name="phone_number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712345678" pattern="(?:\+?254|0)?[17][0-9]{8}" required>
                    <button type="submit" class="btn btn-primary" <?= !$paystackConfigured ? 'disabled title="Configure PAYSTACK_SECRET_KEY to enable"' : ''; ?>>
                        Send M-Pesa Prompt · KES <?= number_format($total, 2); ?>
                    </button>
                </form>
            </div>
        </section>

        <aside class="surface-card">
            <h2 class="payment-review-title">Order Review</h2>
            <div class="summary-row">
                <span>Items</span>
                <span><?= (int)$itemCount; ?></span>
            </div>
            <div class="summary-row">
                <span>Delivery</span>
                <span><?= $total >= 5000 ? 'Free' : 'Standard'; ?></span>
            </div>
            <div class="summary-row total">
                <span>Order Total</span>
                <span>KES <?= number_format($total, 2); ?></span>
            </div>

            <?php if ($customer): ?>
                <div class="delivery-review">
                    <p><strong>Deliver to:</strong> <?= htmlspecialchars($customer['name'], ENT_QUOTES); ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($customer['email'], ENT_QUOTES); ?></p>
                    <p><strong>Address:</strong> <?= htmlspecialchars($customer['address'], ENT_QUOTES); ?></p>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
