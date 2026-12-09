<?php
/** Shared Paystack payment helpers for WOW Shop. */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

function wowPaystackConfig(): array {
    $config = include __DIR__ . '/config.php';
    return is_array($config) ? $config : [];
}

function wowNormalizeKenyanPhone(string $phone): ?string {
    $digits = preg_replace('/\D+/', '', $phone);
    if (preg_match('/^0[17]\d{8}$/', $digits)) {
        return '+254' . substr($digits, 1);
    }
    if (preg_match('/^254[17]\d{8}$/', $digits)) {
        return '+' . $digits;
    }
    if (preg_match('/^[17]\d{8}$/', $digits)) {
        return '+254' . $digits;
    }
    return null;
}

function wowPaystackRequest(string $path, string $method = 'GET', ?array $payload = null): array {
    $config = wowPaystackConfig();
    $secret = (string)($config['paystack_secret'] ?? '');
    if ($secret === '') {
        return ['ok' => false, 'http_status' => 0, 'error' => 'Paystack is not configured.'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'http_status' => 0, 'error' => 'PHP cURL extension is unavailable.'];
    }

    $url = 'https://api.paystack.co/' . ltrim($path, '/');
    $ch = curl_init($url);
    $options = [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json',
            'Accept: application/json',
            'Cache-Control: no-cache',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_SLASHES);
    }
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = is_string($body) ? json_decode($body, true) : null;
    $ok = $curlError === '' && $httpStatus >= 200 && $httpStatus < 300
        && is_array($decoded) && !empty($decoded['status']);
    return [
        'ok' => $ok,
        'http_status' => $httpStatus,
        'data' => is_array($decoded) ? $decoded : [],
        'error' => $curlError !== '' ? $curlError : (string)($decoded['message'] ?? 'Paystack request failed.'),
    ];
}

function wowCreatePendingOrderAndPayment(array $customer, string $channel, ?string $phone, string $reference): array {
    global $conn;
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        throw new RuntimeException('Your cart is empty.');
    }

    $items = $_SESSION['cart'];
    $total = 0.0;
    foreach ($items as $item) {
        if (!isset($item['id'], $item['name'], $item['price'], $item['quantity'])
            || !is_numeric($item['id']) || !is_numeric($item['price']) || !is_numeric($item['quantity'])
            || (int)$item['id'] < 1 || (float)$item['price'] <= 0 || (int)$item['quantity'] < 1) {
            throw new RuntimeException('Your cart contains an invalid item.');
        }
        $total += (float)$item['price'] * (int)$item['quantity'];
    }
    $amountMinor = (int)round($total * 100);
    if ($amountMinor < 1) {
        throw new RuntimeException('The order total must be greater than zero.');
    }

    $paymentMethod = $channel === 'mpesa' ? 'Paystack M-Pesa' : 'Paystack Card';
    $orderStatus = 'Pending';
    $note = 'Awaiting payment confirmation.';
    $userEmail = $_SESSION['username'] ?? $customer['email'];

    $conn->begin_transaction();
    try {
        $orderStmt = $conn->prepare('INSERT INTO orders (customer_name, customer_email, customer_address, total, status, payment_method, status_note, user_email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$orderStmt) throw new RuntimeException('Unable to prepare order record.');
        $orderStmt->bind_param('sssdssss', $customer['name'], $customer['email'], $customer['address'], $total, $orderStatus, $paymentMethod, $note, $userEmail);
        if (!$orderStmt->execute()) throw new RuntimeException('Unable to save order.');
        $orderId = (int)$orderStmt->insert_id;
        $orderStmt->close();

        $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
        if (!$itemStmt) throw new RuntimeException('Unable to prepare order items.');
        foreach ($items as $item) {
            $productId = (int)$item['id'];
            $name = (string)$item['name'];
            $price = (float)$item['price'];
            $quantity = (int)$item['quantity'];
            $subtotal = $price * $quantity;
            $itemStmt->bind_param('iisidd', $orderId, $productId, $name, $price, $quantity, $subtotal);
            if (!$itemStmt->execute()) throw new RuntimeException('Unable to save an order item.');
        }
        $itemStmt->close();

        $paymentStmt = $conn->prepare("INSERT INTO payments (order_id, reference, amount, amount_minor, currency, channel, phone_number, status) VALUES (?, ?, ?, ?, 'KES', ?, ?, 'pending')");
        if (!$paymentStmt) throw new RuntimeException('Unable to prepare payment record.');
        $amountMinorString = (string)$amountMinor;
        $paymentStmt->bind_param('isdsss', $orderId, $reference, $total, $amountMinorString, $channel, $phone);
        if (!$paymentStmt->execute()) throw new RuntimeException('Unable to save payment record.');
        $paymentStmt->close();

        $conn->commit();
        return ['order_id' => $orderId, 'amount' => $total, 'amount_minor' => $amountMinor];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

function wowUpdatePaymentGatewayResponse(string $reference, array $gatewayResponse, string $status = 'pending'): void {
    global $conn;
    $json = json_encode($gatewayResponse, JSON_UNESCAPED_SLASHES);
    $stmt = $conn->prepare('UPDATE payments SET gateway_response = ?, status = ? WHERE reference = ?');
    $stmt->bind_param('sss', $json, $status, $reference);
    $stmt->execute();
    $stmt->close();
}

function wowMarkPaymentSuccessful(array $transaction): bool {
    global $conn;
    $reference = (string)($transaction['reference'] ?? '');
    if ($reference === '' || ($transaction['status'] ?? '') !== 'success'
        || ($transaction['currency'] ?? '') !== 'KES' || !isset($transaction['amount'])) {
        return false;
    }

    $conn->begin_transaction();
    try {
        $find = $conn->prepare('SELECT id, order_id, amount_minor, status FROM payments WHERE reference = ? FOR UPDATE');
        $find->bind_param('s', $reference);
        $find->execute();
        $payment = $find->get_result()->fetch_assoc();
        $find->close();
        if (!$payment || (int)$payment['amount_minor'] !== (int)$transaction['amount']) {
            $conn->rollback();
            return false;
        }
        if ($payment['status'] === 'success') {
            $conn->commit();
            return true;
        }

        $gatewayId = isset($transaction['id']) ? (string)$transaction['id'] : null;
        $gatewayJson = json_encode($transaction, JSON_UNESCAPED_SLASHES);
        $update = $conn->prepare("UPDATE payments SET status = 'success', gateway_transaction_id = ?, gateway_response = ?, paid_at = COALESCE(paid_at, NOW()) WHERE id = ?");
        $paymentId = (int)$payment['id'];
        $update->bind_param('ssi', $gatewayId, $gatewayJson, $paymentId);
        if (!$update->execute()) throw new RuntimeException('Could not update payment status.');
        $update->close();

        $orderId = (int)$payment['order_id'];
        $note = 'Payment confirmed by Paystack.';
        $orderUpdate = $conn->prepare("UPDATE orders SET status_note = ? WHERE id = ?");
        $orderUpdate->bind_param('si', $note, $orderId);
        if (!$orderUpdate->execute()) throw new RuntimeException('Could not update order payment note.');
        $orderUpdate->close();
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('WOW payment success update failed: ' . $e->getMessage());
        return false;
    }
}

function wowFindPayment(string $reference): ?array {
    global $conn;
    $stmt = $conn->prepare('SELECT p.*, o.customer_email, o.customer_name FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.reference = ? LIMIT 1');
    $stmt->bind_param('s', $reference);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
