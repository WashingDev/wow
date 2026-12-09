<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php?redirect=cart.php');
    exit();
}

$pageTitle = 'Shopping Cart — WOW Shop';
$activeNav = 'cart';
$prefillCustomer = $_SESSION['checkout_customer'] ?? [];
$prefillName = $prefillCustomer['name'] ?? '';
$prefillEmail = $prefillCustomer['email'] ?? (filter_var($_SESSION['username'] ?? '', FILTER_VALIDATE_EMAIL) ? $_SESSION['username'] : '');
$prefillAddress = $prefillCustomer['address'] ?? '';

$total = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
}
$freeShipThreshold = 5000;
$progressPct = min(100, (int)round(($total / $freeShipThreshold) * 100));
$remainingForFree = max(0, $freeShipThreshold - $total);

include 'header.php';
?>

<main class="page-content">
    <div class="page-heading">
        <div>
            <h1>Your Shopping Cart</h1>
            <p class="catalog-subtitle">Review your items, adjust quantities, and proceed to checkout.</p>
        </div>
        <a href="index.php" class="btn btn-secondary">← Continue Shopping</a>
    </div>

    <div class="checkout-steps" aria-label="Checkout progress">
        <span class="step-pill is-active">1. Cart &amp; Delivery</span>
        <span aria-hidden="true">→</span>
        <span class="step-pill">2. Payment Method</span>
        <span aria-hidden="true">→</span>
        <span class="step-pill">3. Confirmation</span>
    </div>

    <?php if (isset($_GET['updated'])): ?>
        <div class="toast success" role="status">Cart updated successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET['removed'])): ?>
        <div class="toast success" role="status">Item removed from cart.</div>
    <?php endif; ?>
    <?php if (isset($_GET['cleared'])): ?>
        <div class="toast success" role="status">Cart cleared.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="toast error" role="alert"><?= htmlspecialchars($_GET['error'], ENT_QUOTES); ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['order_success'])): ?>
        <div class="status-card status-card-compact">
            <div class="status-icon success" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </div>
            <h1>Order Confirmed!</h1>
            <p>Thank you for shopping with WOW Shop. Your order <strong>#<?= htmlspecialchars($_GET['order_id'] ?? '', ENT_QUOTES); ?></strong> has been received and is being prepared.</p>
            <div class="center-actions">
                <?php if (!empty($_GET['order_id'])): ?>
                    <a href="track_order.php?order_id=<?= urlencode((string)$_GET['order_id']); ?>" class="btn btn-primary btn-lg">Track Order →</a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-secondary btn-lg">Continue Shopping</a>
            </div>
        </div>
    <?php elseif (empty($_SESSION['cart'])): ?>
        <div class="empty-state">
            <div class="empty-state-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </div>
            <h3>Your cart is empty</h3>
            <p>Looks like you haven't added any items yet. Browse our catalog to find something great.</p>
            <a href="index.php" class="btn btn-primary btn-lg">Explore Products</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <section class="surface-card" aria-label="Cart items">
                <?php foreach ($_SESSION['cart'] as $item):
                    $itemId = (int)$item['id'];
                    $itemTotal = $item['price'] * $item['quantity'];
                    $itemImg = !empty($item['image']) ? 'images/' . $item['image'] : '';
                ?>
                    <div class="cart-item-row">
                        <?php if ($itemImg): ?>
                            <a href="product.php?id=<?= $itemId; ?>">
                                <img class="cart-thumb" src="<?= htmlspecialchars($itemImg, ENT_QUOTES); ?>" alt="<?= htmlspecialchars($item['name'], ENT_QUOTES); ?>">
                            </a>
                        <?php else: ?>
                            <div class="cart-thumb"></div>
                        <?php endif; ?>

                        <div class="cart-item-info">
                            <h3><a href="product.php?id=<?= $itemId; ?>"><?= htmlspecialchars($item['name'], ENT_QUOTES); ?></a></h3>
                            <p class="cart-item-unit">Unit price: KES <?= number_format((float)$item['price'], 2); ?></p>
                            <form method="post" action="cart_action.php" class="inline-form">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= $itemId; ?>">
                                <input type="number" name="quantity" value="<?= (int)$item['quantity']; ?>" min="1" class="qty-input" aria-label="Quantity for <?= htmlspecialchars($item['name'], ENT_QUOTES); ?>">
                                <button type="submit" class="small-btn">Update</button>
                            </form>
                        </div>

                        <div class="cart-item-actions">
                            <span class="cart-item-subtotal">KES <?= number_format($itemTotal, 2); ?></span>
                            <form method="post" action="cart_action.php" class="inline-form">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="id" value="<?= $itemId; ?>">
                                <button type="submit" class="small-btn danger">Remove</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="cart-footer">
                    <span class="small-note">Need to start fresh?</span>
                    <form method="post" action="cart_action.php" class="inline-form">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-secondary btn-sm">Clear Cart</button>
                    </form>
                </div>
            </section>

            <aside class="surface-card checkout-panel" aria-label="Order summary and delivery details">
                <h2>Order Summary</h2>

                <div class="shipping-progress">
                    <?php if ($remainingForFree > 0): ?>
                        <span>Add <strong>KES <?= number_format($remainingForFree, 2); ?></strong> more to unlock <strong>free express delivery</strong>.</span>
                    <?php else: ?>
                        <span class="text-success-strong">✓ You unlocked free express delivery!</span>
                    <?php endif; ?>
                    <progress class="shipping-meter" value="<?= $progressPct; ?>" max="100" aria-label="Free delivery progress"></progress>
                </div>

                <div class="summary-row">
                    <span>Subtotal (<?= (int)$cartCount; ?> items)</span>
                    <span>KES <?= number_format($total, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Delivery</span>
                    <span><?= $remainingForFree <= 0 ? 'Free' : 'Calculated at dispatch'; ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>KES <?= number_format($total, 2); ?></span>
                </div>

                <form action="cart_action.php" method="post" class="checkout-form">
                    <input type="hidden" name="action" value="checkout">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" placeholder="e.g. Jane Doe" value="<?= htmlspecialchars($prefillName, ENT_QUOTES); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($prefillEmail, ENT_QUOTES); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Delivery Address</label>
                        <textarea id="address" name="address" rows="2" placeholder="Street, Estate, City / Town" required><?= htmlspecialchars($prefillAddress, ENT_QUOTES); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">Proceed to Payment →</button>
                </form>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
