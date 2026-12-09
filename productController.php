<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

class ProductController {

    public const ORDER_STATUSES = [
        'Pending' => 'Order received and awaiting confirmation.',
        'Confirmed' => 'Order confirmed and queued for packing.',
        'Processing' => 'Items are being packed for dispatch.',
        'Shipped' => 'Package is on the way to your delivery address.',
        'Delivered' => 'Order has been delivered.',
        'Cancelled' => 'This order was cancelled.',
    ];

    public const TRACKING_STEPS = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];

    public static function getStatusBadgeClass(string $status): string {
        $map = [
            'Pending' => 'status-pending',
            'Confirmed' => 'status-confirmed',
            'Processing' => 'status-processing',
            'Shipped' => 'status-shipped',
            'Delivered' => 'status-delivered',
            'Cancelled' => 'status-cancelled',
        ];
        return $map[$status] ?? 'status-pending';
    }

    public function index($search = '', $sort = 'newest', $category = '') {
        global $conn;

        $conditions = [];
        $params = [];
        $types = '';

        if ($search !== '') {
            $conditions[] = "(name LIKE ? OR description LIKE ? OR category LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'sss';
        }

        if ($category !== '') {
            $conditions[] = "category = ?";
            $params[] = $category;
            $types .= 's';
        }

        $sql = "SELECT * FROM products";
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }

        if ($sort === 'price_asc') {
            $sql .= " ORDER BY price ASC";
        } elseif ($sort === 'price_desc') {
            $sql .= " ORDER BY price DESC";
        } elseif ($sort === 'name_asc') {
            $sql .= " ORDER BY name ASC";
        } else {
            $sql .= " ORDER BY id DESC";
        }

        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
        }

        if (!$result) {
            die("Query failed: " . $conn->error);
        }

        // Gather category counts for storefront filter pills
        $categoryCounts = [];
        $totalCatalogCount = 0;
        $countRes = $conn->query("SELECT category, COUNT(*) AS cnt FROM products GROUP BY category");
        if ($countRes) {
            while ($cRow = $countRes->fetch_assoc()) {
                $catName = $cRow['category'] ?: 'Other';
                $catCount = (int)$cRow['cnt'];
                $categoryCounts[$catName] = $catCount;
                $totalCatalogCount += $catCount;
            }
        }

        include 'products.php';
    }

    public function addToCart($id, $qty = 1, $redirectTo = 'index.php?added=1') {
        global $conn;

        $stmt = $conn->prepare("SELECT id, name, price, image FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if (!$product) {
            header("Location: index.php?error=" . urlencode("Product not found."));
            exit();
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $addQty = max(1, (int)$qty);

        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $product['id']) {
                $item['quantity'] += $addQty;
                header("Location: " . $redirectTo);
                exit();
            }
        }

        $_SESSION['cart'][] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'image' => $product['image'] ?? '',
            'quantity' => $addQty
        ];

        header("Location: " . $redirectTo);
        exit();
    }

    public function updateCart($id, $quantity) {
        if (!isset($_SESSION['cart'])) {
            return;
        }

        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $id) {
                $quantity = max(1, intval($quantity));
                $item['quantity'] = $quantity;
                break;
            }
        }

        header("Location: cart.php?updated=1");
        exit();
    }

    public function removeFromCart($id) {
        if (!isset($_SESSION['cart'])) {
            return;
        }

        foreach ($_SESSION['cart'] as $key => $item) {
            if ($item['id'] == $id) {
                unset($_SESSION['cart'][$key]);
                break;
            }
        }

        $_SESSION['cart'] = array_values($_SESSION['cart']);

        header("Location: cart.php?removed=1");
        exit();
    }

    public function clearCart() {
        unset($_SESSION['cart']);
        header("Location: cart.php?cleared=1");
        exit();
    }

    public function createOrder($customerData, string $paymentMethod = 'Cash on Delivery', ?string $userEmail = null) {
        if (empty($_SESSION['cart'])) {
            return false;
        }

        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        $status = 'Pending';
        $accountEmail = $userEmail ?: ($customerData['email'] ?? null);

        global $conn;
        $stmt = $conn->prepare("INSERT INTO orders (customer_name, customer_email, customer_address, total, status, payment_method, user_email) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssdsss', $customerData['name'], $customerData['email'], $customerData['address'], $total, $status, $paymentMethod, $accountEmail);
        $stmt->execute();
        $orderId = $stmt->insert_id;
        $stmt->close();

        $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($_SESSION['cart'] as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            $itemStmt->bind_param('iisidd', $orderId, $item['id'], $item['name'], $item['price'], $item['quantity'], $subtotal);
            $itemStmt->execute();
        }
        $itemStmt->close();

        unset($_SESSION['cart']);
        return $orderId;
    }

    public function checkout($customerData) {
        $orderId = $this->createOrder($customerData);

        if ($orderId === false) {
            header('Location: cart.php?error=empty_cart');
            exit();
        }

        header('Location: cart.php?order_success=1&order_id=' . $orderId);
        exit();
    }

    public function getOrders() {
        global $conn;
        $result = $conn->query("SELECT * FROM orders ORDER BY id DESC");
        $orders = [];
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
        return $orders;
    }

    public function getOrdersByUserEmail(string $email): array {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM orders WHERE LOWER(customer_email) = LOWER(?) OR LOWER(COALESCE(user_email, '')) = LOWER(?) ORDER BY id DESC");
        $stmt->bind_param('ss', $email, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $orders = [];
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
        $stmt->close();
        return $orders;
    }

    public function getOrderByIdAndEmail(int $orderId, string $email): ?array {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND (LOWER(customer_email) = LOWER(?) OR LOWER(COALESCE(user_email, '')) = LOWER(?))");
        $stmt->bind_param('iss', $orderId, $email, $email);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $order ?: null;
    }

    public function getOrderById(int $orderId): ?array {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $order ?: null;
    }

    public function updateOrderStatus(int $orderId, string $status, string $statusNote = ''): bool {
        if (!array_key_exists($status, self::ORDER_STATUSES)) {
            return false;
        }

        global $conn;
        $note = trim($statusNote);
        $noteParam = $note !== '' ? $note : null;
        $stmt = $conn->prepare("UPDATE orders SET status = ?, status_note = ? WHERE id = ?");
        $stmt->bind_param('ssi', $status, $noteParam, $orderId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getOrderItems($orderId) {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $result = $stmt->get_result();
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
        return $items;
    }

    public function getCartCount() {
        if (empty($_SESSION['cart'])) {
            return 0;
        }

        return array_sum(array_column($_SESSION['cart'], 'quantity'));
    }

    public function getCartTotal() {
        if (empty($_SESSION['cart'])) {
            return 0;
        }

        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        return $total;
    }

    public function getProduct($id) {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getRelatedProducts($category, $excludeId, $limit = 4) {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? AND id != ? ORDER BY id DESC LIMIT ?");
        $stmt->bind_param('sii', $category, $excludeId, $limit);
        $stmt->execute();
        $res = $stmt->get_result();
        $items = [];
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
        return $items;
    }

    public function createProduct($name, $price, $image, $category, $video = null, $description = '') {
        global $conn;
        $stmt = $conn->prepare("INSERT INTO products (name, price, image, category, video, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sdssss', $name, $price, $image, $category, $video, $description);
        return $stmt->execute();
    }

    public function updateProduct($id, $name, $price, $image, $category, $video = null, $description = '') {
        global $conn;
        $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, image = ?, category = ?, video = ?, description = ? WHERE id = ?");
        $stmt->bind_param('sdssssi', $name, $price, $image, $category, $video, $description, $id);
        return $stmt->execute();
    }

    public function deleteProduct($id) {
        global $conn;
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}
