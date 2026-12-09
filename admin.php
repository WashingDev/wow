<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user'] !== 'admin') {
    header('Location: login.php?redirect=admin.php');
    exit();
}

include 'productController.php';

$controller = new ProductController();
$editing = false;
$product = ['id' => '', 'name' => '', 'price' => '', 'image' => '', 'category' => 'Other', 'video' => '', 'description' => ''];
$categories = ['Clothes', 'Shoes', 'Electronics', 'Accessories', 'Home', 'Beauty', 'Sports', 'Other'];

if (isset($_GET['edit'])) {
    $editing = true;
    $product = $controller->getProduct((int)$_GET['edit']);
    if (!$product) {
        header('Location: admin.php?error=Product+not+found');
        exit();
    }
}

$success = isset($_GET['success']) ? htmlspecialchars($_GET['success'], ENT_QUOTES) : '';
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error'], ENT_QUOTES) : '';

include 'db.php';
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
$products = [];
$usedCategories = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
    $usedCategories[$row['category'] ?: 'Other'] = true;
}

$orders = $controller->getOrders();
$statusFilter = trim($_GET['order_status'] ?? '');
$orderStatuses = array_keys(ProductController::ORDER_STATUSES);
$totalRevenue = 0.0;
$pendingOrdersCount = 0;
foreach ($orders as $ord) {
    $totalRevenue += (float)$ord['total'];
    if (($ord['status'] ?? 'Pending') === 'Pending') {
        $pendingOrdersCount++;
    }
}
$filteredOrders = $statusFilter !== ''
    ? array_values(array_filter($orders, fn($o) => ($o['status'] ?? 'Pending') === $statusFilter))
    : $orders;

$pageTitle = 'Admin Dashboard — WOW Shop';
$activeNav = 'admin';
include 'header.php';
?>

<main class="page-content">
    <div class="page-heading">
        <div>
            <h1>Store Admin Dashboard</h1>
            <p class="catalog-subtitle">Manage inventory, media, and customer orders in one place.</p>
        </div>
        <div class="inline-actions">
            <a href="#catalog" class="btn btn-secondary btn-sm">Catalog (<?= count($products); ?>)</a>
            <a href="#orders" class="btn btn-secondary btn-sm">Orders (<?= count($orders); ?>)</a>
            <a href="index.php" class="btn btn-primary btn-sm">View Storefront →</a>
        </div>
    </div>

    <?= $success ? '<div class="toast success" role="status">' . $success . '</div>' : ''; ?>
    <?= $error ? '<div class="toast error" role="alert">' . $error . '</div>' : ''; ?>

    <section class="kpi-grid" aria-label="Store metrics">
        <div class="kpi-card">
            <div class="kpi-label">Total Products</div>
            <div class="kpi-value"><?= count($products); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Active Categories</div>
            <div class="kpi-value"><?= count($usedCategories); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Orders</div>
            <div class="kpi-value"><?= count($orders); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Gross Revenue</div>
            <div class="kpi-value">KES <?= number_format($totalRevenue, 2); ?></div>
        </div>
    </section>

    <section class="admin-section">
        <div class="page-heading section-heading-compact">
            <h2><?= $editing ? 'Edit Product #' . (int)$product['id'] : 'Add New Product'; ?></h2>
            <?php if ($editing): ?>
                <a href="admin.php" class="btn btn-secondary btn-sm">+ Add New Instead</a>
            <?php endif; ?>
        </div>

        <form method="post" action="admin_action.php" class="manage-form" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create'; ?>">
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int)$product['id']; ?>">
                <input type="hidden" name="existing_image" value="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES); ?>">
            <?php endif; ?>

            <div class="admin-form-grid">
                <div>
                    <label for="prod-name">Product Name</label>
                    <input type="text" id="prod-name" name="name" placeholder="e.g. Wireless Noise-Cancelling Headphones" value="<?= htmlspecialchars($product['name'] ?? '', ENT_QUOTES); ?>" required>
                </div>

                <div>
                    <label for="prod-price">Price (KES)</label>
                    <input type="number" id="prod-price" step="0.01" min="0.01" name="price" placeholder="0.00" value="<?= htmlspecialchars($product['price'] ?? '', ENT_QUOTES); ?>" required>
                </div>

                <div>
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <?php foreach ($categories as $categoryOption): ?>
                            <option value="<?= htmlspecialchars($categoryOption, ENT_QUOTES); ?>" <?= ($product['category'] ?? 'Other') === $categoryOption ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($categoryOption, ENT_QUOTES); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="image_file">Product Image <?= $editing ? '(optional replacement)' : '(required)'; ?></label>
                    <input type="file" id="image_file" name="image_file" <?= $editing ? '' : 'required'; ?> accept="image/*">
                    <?php if ($editing && !empty($product['image'])): ?>
                        <p class="small-note mt-sm">Current: <?= htmlspecialchars($product['image'], ENT_QUOTES); ?></p>
                    <?php endif; ?>
                </div>

                <div class="full-span">
                    <label for="description">Product Description (one highlight per line)</label>
                    <textarea id="description" name="description" rows="4" maxlength="2000" placeholder="Enter key product features, one per line..."><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES); ?></textarea>
                </div>

                <div class="full-span">
                    <label for="video_file">Product Video (optional, MP4/WebM/OGG, max 25 MB)</label>
                    <input type="file" id="video_file" name="video_file" accept="video/mp4,video/webm,video/ogg,.ogv,.ogg">
                    <?php if ($editing && !empty($product['video'])): ?>
                        <div class="admin-video-block">
                            <video class="admin-video-preview" controls preload="metadata">
                                <source src="videos/<?= htmlspecialchars($product['video'], ENT_QUOTES); ?>">
                                Your browser does not support video playback.
                            </video>
                            <div class="checkbox-row">
                                <input type="checkbox" id="remove_video" name="remove_video" value="1">
                                <label for="remove_video">Remove the current video</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="manage-form-actions">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Product' : 'Create Product'; ?></button>
                <?php if ($editing): ?>
                    <a href="admin.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section id="catalog" class="admin-section">
        <div class="page-heading section-heading-compact">
            <h2>Product Catalog (<?= count($products); ?>)</h2>
            <input type="search" id="admin-product-filter" class="form-control admin-filter-input" placeholder="Filter catalog by name or category..." aria-label="Filter catalog">
        </div>

        <div class="table-scroll">
            <table class="admin-table" id="admin-catalog-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Media</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $row): ?>
                    <tr>
                        <td>#<?= (int)$row['id']; ?></td>
                        <td>
                            <div class="media-cell">
                                <?php if (!empty($row['image'])): ?>
                                    <img class="admin-thumb" src="images/<?= htmlspecialchars($row['image'], ENT_QUOTES); ?>" alt="<?= htmlspecialchars($row['name'], ENT_QUOTES); ?>">
                                <?php endif; ?>
                                <div>
                                    <strong><?= htmlspecialchars($row['name'], ENT_QUOTES); ?></strong>
                                    <div class="small-note"><a href="product.php?id=<?= (int)$row['id']; ?>" target="_blank">Preview page ↗</a></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-subtle"><?= htmlspecialchars($row['category'] ?? 'Other', ENT_QUOTES); ?></span></td>
                        <td><strong>KES <?= number_format((float)$row['price'], 2); ?></strong></td>
                        <td>
                            <span class="small-note"><?= !empty($row['video']) ? 'Image + Video' : 'Image only'; ?></span>
                        </td>
                        <td>
                            <div class="inline-actions-tight">
                                <a href="admin.php?edit=<?= (int)$row['id']; ?>" class="small-btn">Edit</a>
                                <form method="post" action="admin_action.php" class="inline-form" onsubmit="return confirm('Delete this product?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$row['id']; ?>">
                                    <button type="submit" class="small-btn danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="orders" class="admin-section">
        <div class="page-heading section-heading-compact">
            <div>
                <h2>Customer Orders (<?= count($filteredOrders); ?><?= $statusFilter !== '' ? ' of ' . count($orders) : ''; ?>)</h2>
                <?php if ($pendingOrdersCount > 0): ?>
                    <p class="small-note"><?= $pendingOrdersCount; ?> pending confirmation</p>
                <?php endif; ?>
            </div>
            <div class="category-pills admin-status-pills" role="navigation" aria-label="Filter orders by status">
                <a href="admin.php#orders" class="category-pill <?= $statusFilter === '' ? 'is-active' : ''; ?>">All</a>
                <?php foreach ($orderStatuses as $st): ?>
                    <a href="admin.php?order_status=<?= urlencode($st); ?>#orders" class="category-pill <?= $statusFilter === $st ? 'is-active' : ''; ?>">
                        <?= htmlspecialchars($st, ENT_QUOTES); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($filteredOrders)): ?>
            <p class="small-note">No orders match this filter.</p>
        <?php else: ?>
            <?php foreach ($filteredOrders as $order):
                $orderStatus = $order['status'] ?? 'Pending';
                $badgeClass = ProductController::getStatusBadgeClass($orderStatus);
                $paymentMethod = $order['payment_method'] ?? 'Cash on Delivery';
                $statusNote = $order['status_note'] ?? '';
                $updatedAt = $order['updated_at'] ?? $order['created_at'];
            ?>
                <article class="order-card">
                    <div class="order-card-head">
                        <div>
                            <div class="inline-actions">
                                <strong>Order #<?= (int)$order['id']; ?></strong>
                                <span class="status-badge <?= $badgeClass; ?>"><?= htmlspecialchars($orderStatus, ENT_QUOTES); ?></span>
                                <span class="badge badge-subtle"><?= htmlspecialchars($paymentMethod, ENT_QUOTES); ?></span>
                            </div>
                            <div class="small-note mt-xs">
                                Placed: <?= htmlspecialchars($order['created_at'], ENT_QUOTES); ?>
                                <?php if ($updatedAt && $updatedAt !== $order['created_at']): ?>
                                    • Updated: <?= htmlspecialchars($updatedAt, ENT_QUOTES); ?>
                                <?php endif; ?>
                            </div>
                            <div class="small-note mt-xs">
                                <?= htmlspecialchars($order['customer_name'], ENT_QUOTES); ?> •
                                <?= htmlspecialchars($order['customer_email'], ENT_QUOTES); ?>
                                <?php if (!empty($order['customer_address'])): ?>
                                    • <?= htmlspecialchars($order['customer_address'], ENT_QUOTES); ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($statusNote !== ''): ?>
                                <div class="small-note mt-xs">Note: <strong><?= htmlspecialchars($statusNote, ENT_QUOTES); ?></strong></div>
                            <?php endif; ?>
                        </div>
                        <div class="price">KES <?= number_format((float)$order['total'], 2); ?></div>
                    </div>

                    <ul class="order-items-list">
                        <?php foreach ($controller->getOrderItems((int)$order['id']) as $item): ?>
                            <li>
                                <?= htmlspecialchars($item['product_name'], ENT_QUOTES); ?> × <?= (int)$item['quantity']; ?>
                                <span class="small-note">(@ KES <?= number_format((float)$item['price'], 2); ?>)</span>
                                — <strong>KES <?= number_format((float)$item['subtotal'], 2); ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <form method="post" action="admin_action.php" class="admin-order-form">
                        <input type="hidden" name="action" value="update_order_status">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id']; ?>">
                        <label for="order-status-<?= (int)$order['id']; ?>" class="small-note">Order State</label>
                        <select id="order-status-<?= (int)$order['id']; ?>" name="status" class="form-control admin-order-select">
                            <?php foreach ($orderStatuses as $stOption): ?>
                                <option value="<?= htmlspecialchars($stOption, ENT_QUOTES); ?>" <?= $orderStatus === $stOption ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($stOption, ENT_QUOTES); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="status_note" class="form-control admin-order-note" maxlength="255" placeholder="Optional tracking/status note (e.g. Dispatched with rider)" value="<?= htmlspecialchars($statusNote, ENT_QUOTES); ?>" aria-label="Status note for order #<?= (int)$order['id']; ?>">
                        <button type="submit" class="btn btn-primary btn-sm">Update State</button>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>

<?php include 'footer.php'; ?>

<script>
const filterInput = document.getElementById('admin-product-filter');
const tableRows = document.querySelectorAll('#admin-catalog-table tbody tr');
if (filterInput) {
    filterInput.addEventListener('input', () => {
        const q = filterInput.value.trim().toLowerCase();
        tableRows.forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
</script>
</body>
</html>
