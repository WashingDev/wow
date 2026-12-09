<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php?redirect=cart.php');
    exit();
}

include 'productController.php';

$controller = new ProductController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update' && isset($_POST['id'], $_POST['quantity'])) {
        $controller->updateCart((int)$_POST['id'], (int)$_POST['quantity']);
    }

    if ($action === 'remove' && isset($_POST['id'])) {
        $controller->removeFromCart((int)$_POST['id']);
    }

    if ($action === 'clear') {
        $controller->clearCart();
    }

    if ($action === 'checkout') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $address === '') {
            header('Location: cart.php?error=' . urlencode('Please enter a valid name, email, and delivery address.'));
            exit();
        }

        $_SESSION['checkout_customer'] = [
            'name' => $name,
            'email' => $email,
            'address' => $address,
        ];

        header('Location: payment_methods.php');
        exit();
    }

    if ($action === 'place_order') {
        if (empty($_SESSION['cart'])) {
            header('Location: cart.php?error=' . urlencode('Your cart is empty.'));
            exit();
        }

        $fallbackEmail = $_SESSION['username'] ?? 'customer@myshop.co.ke';
        $customerData = $_SESSION['checkout_customer'] ?? [
            'name' => explode('@', $fallbackEmail)[0] ?: 'Customer',
            'email' => $fallbackEmail,
            'address' => 'Cash on Delivery (Address provided at confirmation)',
        ];

        $userEmail = $_SESSION['username'] ?? null;
        $orderId = $controller->createOrder($customerData, 'Cash on Delivery', $userEmail);
        unset($_SESSION['checkout_customer']);

        if ($orderId === false) {
            header('Location: cart.php?error=' . urlencode('Unable to place order.'));
            exit();
        }

        header('Location: cart.php?order_success=1&order_id=' . urlencode((string)$orderId));
        exit();
    }
}

header('Location: cart.php');
exit();
