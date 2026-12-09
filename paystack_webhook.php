<?php
require_once __DIR__ . '/paystack_common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST'); exit('Method not allowed.');
}
$config = wowPaystackConfig();
$secret = (string)($config['paystack_secret'] ?? '');
$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
if ($secret === '' || !is_string($rawBody) || $rawBody === '' || !is_string($signature)
    || !hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature)) {
    http_response_code(401); exit('Invalid signature.');
}
$event = json_decode($rawBody, true);
if (!is_array($event)) {
    http_response_code(400); exit('Invalid JSON.');
}
if (($event['event'] ?? '') === 'charge.success') {
    $transaction = $event['data'] ?? [];
    $reference = (string)($transaction['reference'] ?? '');
    $payment = $reference !== '' ? wowFindPayment($reference) : null;
    if ($payment && (int)($transaction['amount'] ?? 0) === (int)$payment['amount_minor']
        && ($transaction['currency'] ?? '') === 'KES' && ($transaction['status'] ?? '') === 'success') {
        if (!wowMarkPaymentSuccessful($transaction)) {
            http_response_code(500); exit('Could not persist payment confirmation.');
        }
    }
}
http_response_code(200);
echo 'OK';
