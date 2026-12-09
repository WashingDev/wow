<?php
require_once __DIR__ . '/paystack_common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST'); exit('Method not allowed.');
}
if (!isset($_SESSION['user'])) {
    header('Location: login.php?redirect=cart.php'); exit();
}
if (empty($_SESSION['cart'])) {
    header('Location: cart.php?error=' . urlencode('Your cart is empty.')); exit();
}
$customer = $_SESSION['checkout_customer'] ?? null;
if (!$customer || empty($customer['name']) || empty($customer['address']) || !filter_var($customer['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
    header('Location: cart.php?error=' . urlencode('Please enter valid delivery details before payment.')); exit();
}
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
    header('Location: payment_methods.php?error=' . urlencode('Your checkout session expired. Please try again.')); exit();
}

$channel = $_POST['payment_channel'] ?? 'card';
if (!in_array($channel, ['card', 'mpesa'], true)) {
    header('Location: payment_methods.php?error=' . urlencode('Select a valid payment method.')); exit();
}
$phone = null;
if ($channel === 'mpesa') {
    $phone = wowNormalizeKenyanPhone((string)($_POST['phone_number'] ?? ''));
    if ($phone === null) {
        header('Location: payment_methods.php?error=' . urlencode('Enter a valid Kenyan M-Pesa number, e.g. 0712345678.')); exit();
    }
}
$config = wowPaystackConfig();
if (empty($config['paystack_secret'])) {
    header('Location: payment_methods.php?error=' . urlencode('Paystack is not configured yet.')); exit();
}
try {
    $reference = 'WOW-' . strtoupper(bin2hex(random_bytes(12)));
    $created = wowCreatePendingOrderAndPayment($customer, $channel, $phone, $reference);
} catch (Throwable $e) {
    error_log('WOW order/payment creation failed: ' . $e->getMessage());
    header('Location: payment_methods.php?error=' . urlencode('Unable to create your order. Please try again.')); exit();
}

$amount = $created['amount_minor'];
if ($channel === 'card') {
    $baseUrl = rtrim((string)($config['base_url'] ?? ''), '/');
    $result = wowPaystackRequest('transaction/initialize', 'POST', [
        'email' => $customer['email'], 'amount' => $amount, 'currency' => 'KES',
        'reference' => $reference, 'callback_url' => $baseUrl . '/paystack_callback.php',
        'metadata' => ['order_id' => $created['order_id'], 'customer_name' => $customer['name']],
    ]);
    $authUrl = $result['data']['data']['authorization_url'] ?? '';
    if (!$result['ok'] || !is_string($authUrl) || !filter_var($authUrl, FILTER_VALIDATE_URL) || parse_url($authUrl, PHP_URL_SCHEME) !== 'https') {
        wowUpdatePaymentGatewayResponse($reference, $result, 'failed');
        header('Location: payment_methods.php?error=' . urlencode('Unable to start card payment. Your order is saved; please retry or contact support.')); exit();
    }
    wowUpdatePaymentGatewayResponse($reference, $result['data']);
    unset($_SESSION['cart'], $_SESSION['checkout_customer']);
    header('Location: ' . $authUrl); exit();
}

$result = wowPaystackRequest('charge', 'POST', [
    'email' => $customer['email'], 'amount' => $amount, 'currency' => 'KES',
    'reference' => $reference,
    'mobile_money' => ['phone' => $phone, 'provider' => 'mpesa'],
    'metadata' => ['order_id' => $created['order_id'], 'customer_name' => $customer['name']],
]);
$data = $result['data']['data'] ?? [];
if (!$result['ok'] || !in_array(($data['status'] ?? ''), ['pay_offline', 'pending', 'success'], true)) {
    wowUpdatePaymentGatewayResponse($reference, $result, 'failed');
    header('Location: payment_methods.php?error=' . urlencode('Unable to send the M-Pesa prompt. Your order is saved; please retry or contact support.')); exit();
}
wowUpdatePaymentGatewayResponse($reference, $result['data']);
unset($_SESSION['cart'], $_SESSION['checkout_customer']);
header('Location: mpesa_pending.php?reference=' . urlencode($reference));
exit();
