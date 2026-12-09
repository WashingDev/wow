<?php
require_once __DIR__ . '/paystack_common.php';

$reference = isset($_GET['reference']) && is_string($_GET['reference']) ? trim($_GET['reference']) : '';
$payment = $reference !== '' ? wowFindPayment($reference) : null;
$isSuccess = false;
$message = 'We could not confirm this payment. If your account was charged, contact support with your payment reference.';
$orderId = $payment ? (string)$payment['order_id'] : '';

if ($payment) {
    if ($payment['status'] === 'success') {
        $isSuccess = true;
        $message = 'Payment confirmed. Thank you for your purchase!';
    } else {
        $verification = wowPaystackRequest('transaction/verify/' . rawurlencode($reference));
        $transaction = $verification['data']['data'] ?? [];
        $valid = $verification['ok'] && ($transaction['status'] ?? '') === 'success'
            && ($transaction['currency'] ?? '') === 'KES'
            && (int)($transaction['amount'] ?? 0) === (int)$payment['amount_minor']
            && hash_equals($reference, (string)($transaction['reference'] ?? ''));
        if ($valid && wowMarkPaymentSuccessful($transaction)) {
            $isSuccess = true;
            $message = 'Payment confirmed. Thank you for your purchase!';
        } elseif ($verification['ok']) {
            wowUpdatePaymentGatewayResponse($reference, $transaction ?: $verification['data'], 'failed');
            $message = 'Payment has not been confirmed. If you completed payment, please contact support with reference ' . $reference . '.';
        } else {
            $message = 'Payment verification is temporarily unavailable. Please refresh this page later or contact support with reference ' . $reference . '.';
        }
    }
} else {
    http_response_code(404);
    $message = 'This payment reference was not found. Please contact support if your account was charged.';
}

$pageTitle = 'Paystack Payment — WOW Shop';
$activeNav = 'cart';
include 'header.php';
?>
<main class="page-content">
    <div class="status-card">
        <div class="status-icon <?= $isSuccess ? 'success' : 'warning'; ?>" aria-hidden="true">
            <?php if ($isSuccess): ?><span aria-hidden="true">✓</span><?php else: ?><span aria-hidden="true">!</span><?php endif; ?>
        </div>
        <h1><?= $isSuccess ? 'Payment Successful' : 'Payment Status'; ?></h1>
        <p><?= htmlspecialchars($message, ENT_QUOTES); ?></p>
        <?php if ($orderId !== ''): ?><p><strong>Order Reference: #<?= htmlspecialchars($orderId, ENT_QUOTES); ?></strong></p><?php endif; ?>
        <div class="center-actions">
            <?php if ($isSuccess && ctype_digit($orderId)): ?><a href="track_order.php?order_id=<?= urlencode($orderId); ?>" class="btn btn-primary btn-lg">Track Order →</a><?php endif; ?>
            <a href="index.php" class="btn btn-secondary btn-lg">Back to Store</a>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>
</body></html>
