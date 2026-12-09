<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user'] !== 'admin') {
    header('Location: login.php?redirect=admin.php');
    exit();
}

include 'productController.php';

$controller = new ProductController();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) {
    header('Location: admin.php?error=Invalid+request');
    exit();
}

$action = $_POST['action'];

function uploadImageFile($file): ?string {
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes, true)) {
        return null;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid('prod_', true) . '.' . $ext;
    $targetDir = __DIR__ . '/images';

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $targetPath = $targetDir . '/' . $newName;
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $newName;
    }

    return null;
}

function uploadProductVideoFile($file): ?string {
    if (!isset($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $maxSize = 25 * 1024 * 1024;
    if (!is_uploaded_file($file['tmp_name']) || filesize($file['tmp_name']) > $maxSize) {
        return null;
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowedTypes = [
        'mp4' => ['video/mp4'],
        'webm' => ['video/webm'],
        'ogv' => ['video/ogg', 'application/ogg'],
        'ogg' => ['video/ogg', 'application/ogg']
    ];
    if (!isset($allowedTypes[$extension])) {
        return null;
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowedTypes[$extension], true)) {
        return null;
    }

    $targetDir = __DIR__ . '/videos';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        return null;
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $extension;
    if (move_uploaded_file($file['tmp_name'], $targetDir . '/' . $newName)) {
        return $newName;
    }

    return null;
}

function uploadOptionalProductVideo(): array {
    if (!isset($_FILES['video_file']) || ($_FILES['video_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, false];
    }

    $filename = uploadProductVideoFile($_FILES['video_file']);
    return [$filename, $filename === null];
}

function deleteProductVideoFile(?string $filename): void {
    if (!$filename) {
        return;
    }

    $path = __DIR__ . '/videos/' . basename($filename);
    if (is_file($path) && !unlink($path)) {
        error_log('Unable to remove product video: ' . $path);
    }
}

if ($action === 'create') {
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!$name || $price <= 0 || !$category) {
        header('Location: admin.php?error=Invalid+input');
        exit();
    }

    [$uploadedVideo, $videoUploadFailed] = uploadOptionalProductVideo();
    if ($videoUploadFailed) {
        header('Location: admin.php?error=Video+must+be+MP4%2C+WebM+or+OGG+and+25+MB+or+smaller');
        exit();
    }

    $uploadedImage = uploadImageFile($_FILES['image_file'] ?? []);
    if (!$uploadedImage) {
        deleteProductVideoFile($uploadedVideo);
        header('Location: admin.php?error=Valid+image+required');
        exit();
    }

    $created = $controller->createProduct($name, $price, $uploadedImage, $category, $uploadedVideo, $description);
    if ($created) {
        header('Location: admin.php?success=Product+created');
    } else {
        deleteProductVideoFile($uploadedVideo);
        header('Location: admin.php?error=Create+failed');
    }
    exit();
}

if ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $existingImage = trim($_POST['existing_image'] ?? '');
    $product = $id ? $controller->getProduct($id) : null;

    if (!$product || !$name || $price <= 0 || !$category) {
        header('Location: admin.php?error=Invalid+input');
        exit();
    }

    [$uploadedVideo, $videoUploadFailed] = uploadOptionalProductVideo();
    if ($videoUploadFailed) {
        header('Location: admin.php?error=Video+must+be+MP4%2C+WebM+or+OGG+and+25+MB+or+smaller');
        exit();
    }

    $uploadedImage = uploadImageFile($_FILES['image_file'] ?? []);
    $imageToUse = $uploadedImage ?: $existingImage;
    $existingVideo = $product['video'] ?? null;
    $videoToUse = $uploadedVideo ?? (isset($_POST['remove_video']) ? null : $existingVideo);

    if (!$imageToUse) {
        deleteProductVideoFile($uploadedVideo);
        header('Location: admin.php?error=Invalid+input');
        exit();
    }

    $updated = $controller->updateProduct($id, $name, $price, $imageToUse, $category, $videoToUse, $description);
    if ($updated) {
        if ($uploadedVideo || isset($_POST['remove_video'])) {
            deleteProductVideoFile($existingVideo);
        }
        header('Location: admin.php?success=Product+updated');
    } else {
        deleteProductVideoFile($uploadedVideo);
        header('Location: admin.php?error=Update+failed');
    }
    exit();
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) {
        header('Location: admin.php?error=Invalid+product');
        exit();
    }

    $product = $controller->getProduct($id);
    $deleted = $product ? $controller->deleteProduct($id) : false;
    if ($deleted) {
        deleteProductVideoFile($product['video'] ?? null);
        header('Location: admin.php?success=Product+deleted');
    } else {
        header('Location: admin.php?error=Delete+failed');
    }
    exit();
}

if ($action === 'update_order_status') {
    $orderId = filter_var($_POST['order_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $status = trim($_POST['status'] ?? '');
    $statusNote = trim($_POST['status_note'] ?? '');

    if (!$orderId || !array_key_exists($status, ProductController::ORDER_STATUSES)) {
        header('Location: admin.php?error=Invalid+order+status#orders');
        exit();
    }

    if ($controller->updateOrderStatus($orderId, $status, $statusNote)) {
        header('Location: admin.php?success=' . urlencode("Order #$orderId updated to $status") . '#orders');
    } else {
        header('Location: admin.php?error=Unable+to+update+order+status#orders');
    }
    exit();
}

header('Location: admin.php?error=Unknown+action');
exit();