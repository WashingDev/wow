<?php
require_once __DIR__ . '/paystack_common.php';
$reference = isset($_GET['reference']) && is_string($_GET['reference']) ? trim($_GET['reference']) : '';
$payment = $reference !== '' ? wowFindPayment($reference) : null;
if ($payment && $payment['status'] === 'pending') {
    $verification = wowPaystackRequest('transaction/verify/' . rawurlencode($reference));
    $transaction = $verification['data']['data'] ?? [];
    if ($verification['ok'] && ($transaction['status'] ?? '') === 'success'
        && ($transaction['currency'] ?? '') === 'KES'
        && (int)($transaction['amount'] ?? 0) === (int)$payment['amount_minor']
        && hash_equals($reference, (string)($transaction['reference'] ?? ''))) {
        wowMarkPaymentSuccessful($transaction);
        $payment = wowFindPayment($reference);
    } elseif ($verification['ok'] && in_array(($transaction['status'] ?? ''), ['failed', 'abandoned'], true)) {
        wowUpdatePaymentGatewayResponse($reference, $transaction, 'failed');
        $payment = wowFindPayment($reference);
    }
}
if (!$payment) { http_response_code(404); exit('Payment not found.'); }
$pageTitle = 'M-Pesa Payment — WOW Shop';
$activeNav = 'cart';
include 'header.php';
?>
<main class="page-content">
    <div class="status-card">
        <div class="status-icon warning" aria-hidden="true">…</div>
        <h1><?= $payment['status'] === 'success' ? 'Payment Confirmed' : 'Check Your Phone'; ?></h1>
        <?php if ($payment['status'] === 'success'): ?>
            <p>Your M-Pesa payment has been confirmed.</p>
            <a class="btn btn-primary" href="track_order.php?order_id=<?= (int)$payment['order_id']; ?>">Track Order →</a>
        <?php else: ?>
            <p>We have sent an M-Pesa payment request to <?= htmlspecialchars((string)$payment['phone_number'], ENT_QUOTES); ?>. Enter your M-Pesa PIN on your phone to approve it.</p>
            <p><strong>Payment reference:</strong> <?= htmlspecialchars($reference, ENT_QUOTES); ?></p>
            <p>Keep this page open. Payment confirmation may take a short time. If it does not update, use the payment reference when contacting support.</p>
            <p><a class="btn btn-secondary" href="mpesa_pending.php?reference=<?= urlencode($reference); ?>">Refresh payment status</a></p>
        <?php endif; ?>
        <a href="index.php" class="btn btn-secondary">Back to Store</a>
    </div>
</main>
<?php include 'footer.php'; ?>
</body></html>
