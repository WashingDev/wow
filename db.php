<?php
$config = require __DIR__ . '/config.php';

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(
        (string)$config['db_host'],
        (string)$config['db_user'],
        (string)$config['db_password'],
        (string)$config['db_name'],
        (int)$config['db_port']
    );
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    error_log('WOW Shop database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('The store is temporarily unavailable. Please try again later.');
}

// Ensure the products table has image support.
$hasImage = $conn->query("SHOW COLUMNS FROM products LIKE 'image'");
if ($hasImage->num_rows === 0) {
    $conn->query("ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL");
}

// Ensure the products table supports categories.
$hasCategory = $conn->query("SHOW COLUMNS FROM products LIKE 'category'");
if ($hasCategory->num_rows === 0) {
    $conn->query("ALTER TABLE products ADD COLUMN category VARCHAR(100) NOT NULL DEFAULT 'Other'");
}

// Ensure the products table supports optional product videos.
$hasVideo = $conn->query("SHOW COLUMNS FROM products LIKE 'video'");
if ($hasVideo->num_rows === 0) {
    $conn->query("ALTER TABLE products ADD COLUMN video VARCHAR(255) NULL");
}

// Ensure the products table supports optional product descriptions.
$hasDescription = $conn->query("SHOW COLUMNS FROM products LIKE 'description'");
if ($hasDescription->num_rows === 0) {
    $conn->query("ALTER TABLE products ADD COLUMN description TEXT NULL");
}

// Create orders and order_items tables for admin order view and customer tracking.
$conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(200) NOT NULL,
    customer_email VARCHAR(200) NOT NULL,
    customer_address TEXT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Pending',
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
    status_note VARCHAR(255) NULL,
    user_email VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Ensure existing orders tables get tracking columns safely.
$orderColumns = [
    'status' => "ALTER TABLE orders ADD COLUMN status VARCHAR(40) NOT NULL DEFAULT 'Pending'",
    'payment_method' => "ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery'",
    'status_note' => "ALTER TABLE orders ADD COLUMN status_note VARCHAR(255) NULL",
    'user_email' => "ALTER TABLE orders ADD COLUMN user_email VARCHAR(255) NULL",
    'updated_at' => "ALTER TABLE orders ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
];
foreach ($orderColumns as $col => $alterSql) {
    $colCheck = $conn->query("SHOW COLUMNS FROM orders LIKE '$col'");
    if ($colCheck->num_rows === 0) {
        $conn->query($alterSql);
    }
}

$conn->query("CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Persistent Paystack payment attempts, linked to the existing orders table.
$conn->query("CREATE TABLE IF NOT EXISTS payments (
    id INT(11) NOT NULL AUTO_INCREMENT,
    order_id INT(11) NOT NULL,
    reference VARCHAR(100) NOT NULL,
    gateway_transaction_id VARCHAR(100) DEFAULT NULL,
    amount DECIMAL(10,2) NOT NULL,
    amount_minor BIGINT NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'KES',
    channel VARCHAR(30) NOT NULL,
    phone_number VARCHAR(20) DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    gateway_response LONGTEXT DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_reference (reference),
    UNIQUE KEY uq_gateway_transaction (gateway_transaction_id),
    KEY idx_payment_order (order_id),
    KEY idx_payment_status (status),
    CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
