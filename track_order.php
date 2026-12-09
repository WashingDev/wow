<?php
session_start();
include 'productController.php';

$controller = new ProductController();
$orderIdInput = filter_var($_GET['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$emailInput = trim($_GET['email'] ?? '');
$loggedInEmail = $_SESSION['username'] ?? '';

$trackedOrder = null;
$lookupError = '';
$myOrders = [];

if ($loggedInEmail !== '') {
    $myOrders = $controller->getOrdersByUserEmail($loggedInEmail);
}

if ($orderIdInput > 0) {
    if ($emailInput !== '') {
        if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
            $lookupError = 'Please enter a valid email address.';
        } else {
            $trackedOrder = $controller->getOrderByIdAndEmail($orderIdInput, $emailInput);
            if (!$trackedOrder) {
                $lookupError = 'No order found matching that Order # and email address.';
            }
        }
    } elseif ($loggedInEmail !== '') {
        if (($_SESSION['user'] ?? '') === 'admin') {
            $trackedOrder = $controller->getOrderById($orderIdInput);
        } else {
            $trackedOrder = $controller->getOrderByIdAndEmail($orderIdInput, $loggedInEmail);
        }
        if (!$trackedOrder) {
            $lookupError = 'Order #' . $orderIdInput . ' was not found for your account. Enter the checkout email below if you used a different email.';
        }
    } else {
        $lookupError = 'Please enter the email address used for your order.';
    }
}

$pageTitle = 'Track Order — WOW Shop';
$activeNav = 'track';
include 'header.php';

$renderOrderTracker = function (array $order) use ($controller): void {
    $status = $order['status'] ?? 'Pending';
    $badgeClass = ProductController::getStatusBadgeClass($status);
    $statusDesc = ProductController::ORDER_STATUSES[$status] ?? 'Order status updated.';
    $steps = ProductController::TRACKING_STEPS;
    $currentIdx = array_search($status, $steps, true);
    $items = $controller->getOrderItems((int)$order['id']);
    $updatedAt = $order['updated_at'] ?? $order['created_at'];
    ?>
    <article class="surface-card tracked-order-card">
        <div class="order-card-head">
            <div>
                <div class="inline-actions">
                    <h2>Order #<?= (int)$order['id']; ?></h2>
                    <span class="status-badge <?= $badgeClass; ?>"><?= htmlspecialchars($status, ENT_QUOTES); ?></span>
                    <span class="badge badge-subtle"><?= htmlspecialchars($order['payment_method'] ?? 'Cash on Delivery', ENT_QUOTES); ?></span>
                </div>
                <p class="small-note mt-xs">
                    Placed on <?= htmlspecialchars($order['created_at'], ENT_QUOTES); ?>
                    <?php if ($updatedAt): ?>
                        • Last updated <?= htmlspecialchars($updatedAt, ENT_QUOTES); ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="price">KES <?= number_format((float)$order['total'], 2); ?></div>
        </div>

        <p class="tracker-summary-text"><?= htmlspecialchars($statusDesc, ENT_QUOTES); ?></p>

        <?php if (!empty($order['status_note'])): ?>
            <div class="toast warning tracker-note" role="status">
                <span><strong>Update Note:</strong> <?= htmlspecialchars($order['status_note'], ENT_QUOTES); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($status === 'Cancelled'): ?>
            <div class="toast error" role="status">
                <span>This order has been cancelled. Contact support if you have any questions.</span>
            </div>
        <?php else: ?>
            <ol class="order-tracker" aria-label="Order progress">
                <?php foreach ($steps as $idx => $stepName):
                    $stepClass = '';
                    if ($currentIdx !== false) {
                        if ($idx < $currentIdx) {
                            $stepClass = 'is-complete';
                        } elseif ($idx === $currentIdx) {
                            $stepClass = 'is-current';
                        }
                    }
                ?>
                    <li class="tracker-step <?= $stepClass; ?>">
                        <span class="tracker-dot" aria-hidden="true"><?= $idx < ($currentIdx !== false ? $currentIdx : -1) ? '✓' : ($idx + 1); ?></span>
                        <span class="tracker-label"><?= htmlspecialchars($stepName, ENT_QUOTES); ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <div class="tracked-order-details">
            <div>
                <h3>Delivery Details</h3>
                <p class="small-note mt-xs"><strong>Recipient:</strong> <?= htmlspecialchars($order['customer_name'], ENT_QUOTES); ?></p>
                <p class="small-note"><strong>Email:</strong> <?= htmlspecialchars($order['customer_email'], ENT_QUOTES); ?></p>
                <p class="small-note"><strong>Address:</strong> <?= htmlspecialchars($order['customer_address'], ENT_QUOTES); ?></p>
            </div>
            <div>
                <h3>Items Ordered</h3>
                <ul class="order-items-list mt-xs">
                    <?php foreach ($items as $item): ?>
                        <li>
                            <?= htmlspecialchars($item['product_name'], ENT_QUOTES); ?> × <?= (int)$item['quantity']; ?>
                            — <strong>KES <?= number_format((float)$item['subtotal'], 2); ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </article>
    <?php
};
?>

<main class="page-content">
    <div class="page-heading">
        <div>
            <h1>Track Your Order</h1>
            <p class="catalog-subtitle">Check real-time order progress from confirmation through delivery.</p>
        </div>
        <a href="index.php" class="btn btn-secondary">← Back to Shop</a>
    </div>

    <section class="surface-card track-lookup-card">
        <h2 class="section-heading-compact">Look Up an Order</h2>
        <form method="get" action="track_order.php" class="track-lookup-form">
            <div>
                <label for="track-order-id">Order Number (#)</label>
                <input type="number" id="track-order-id" name="order_id" class="form-control" min="1" placeholder="e.g. 1" value="<?= $orderIdInput > 0 ? $orderIdInput : ''; ?>" required>
            </div>
            <div>
                <label for="track-email">Checkout Email Address</label>
                <input type="email" id="track-email" name="email" class="form-control" placeholder="you@example.com" value="<?= htmlspecialchars($emailInput !== '' ? $emailInput : $loggedInEmail, ENT_QUOTES); ?>" required>
            </div>
            <div class="track-submit-wrap">
                <button type="submit" class="btn btn-primary btn-block">Track Order</button>
            </div>
        </form>
    </section>

    <?php if ($lookupError !== ''): ?>
        <div class="toast error" role="alert"><?= htmlspecialchars($lookupError, ENT_QUOTES); ?></div>
    <?php endif; ?>

    <?php if ($trackedOrder): ?>
        <section aria-label="Tracked order status">
            <?php $renderOrderTracker($trackedOrder); ?>
        </section>
    <?php endif; ?>

    <?php if ($loggedInEmail !== ''): ?>
        <section class="my-orders-section" aria-label="Your recent orders">
            <div class="page-heading section-heading-compact">
                <div>
                    <h2>Your Orders (<?= count($myOrders); ?>)</h2>
                    <p class="small-note">Showing orders linked to <?= htmlspecialchars($loggedInEmail, ENT_QUOTES); ?></p>
                </div>
            </div>

            <?php if (empty($myOrders)): ?>
                <div class="empty-state">
                    <h3>No orders found for your account yet</h3>
                    <p>Once you place an order, you can follow every step of its delivery right here.</p>
                    <a href="index.php" class="btn btn-primary">Start Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($myOrders as $myOrder):
                    if ($trackedOrder && (int)$trackedOrder['id'] === (int)$myOrder['id']) {
                        continue;
                    }
                    $renderOrderTracker($myOrder);
                endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
