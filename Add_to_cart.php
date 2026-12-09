<?php
session_start();

$productId = filter_var($_POST['id'] ?? $_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$qty = filter_var($_POST['qty'] ?? $_GET['qty'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

if (!isset($_SESSION['user'])) {
    if (!$productId) {
        header('Location: index.php');
        exit();
    }

    header('Location: login.php?add_to_cart_id=' . $productId);
    exit();
}

include 'productController.php';

$controller = new ProductController();

if ($productId) {
    $returnTo = $_POST['return_to'] ?? $_GET['return_to'] ?? '';
    $redirectTo = ($returnTo === 'product') ? ('product.php?id=' . $productId . '&added=1') : 'index.php?added=1';
    $controller->addToCart($productId, $qty, $redirectTo);
}

header('Location: index.php');
exit();
