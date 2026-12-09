<?php
session_start();
include 'productController.php';

$controller = new ProductController();
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$product = $id ? $controller->getProduct($id) : null;

if (!$product) {
    header('Location: index.php?error=' . urlencode('Product not found.'));
    exit();
}

$pName = $product['name'] ?? '';
$pCategory = $product['category'] ?? 'Other';
$pPrice = (float)$product['price'];
$pImage = $product['image'] ?? '';
$pVideo = $product['video'] ?? '';
$pDesc = trim($product['description'] ?? '');
$descLines = $pDesc !== '' ? array_values(array_filter(array_map('trim', preg_split('/\R/', $pDesc)))) : [];
$related = $controller->getRelatedProducts($pCategory, $id, 4);

$pageTitle = $pName . ' — WOW Shop';
$activeNav = 'home';
include 'header.php';
?>

<main class="page-content">
    <?php if (isset($_GET['added'])): ?>
        <div class="toast success" id="product-added-toast" role="status">
            <span><strong><?= htmlspecialchars($pName, ENT_QUOTES); ?></strong> added to your cart.</span>
            <a href="cart.php" class="btn btn-primary btn-sm">Go to Cart →</a>
        </div>
    <?php endif; ?>

    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span aria-hidden="true">/</span>
        <a href="index.php?category=<?= urlencode($pCategory); ?>"><?= htmlspecialchars($pCategory, ENT_QUOTES); ?></a>
        <span aria-hidden="true">/</span>
        <span><?= htmlspecialchars($pName, ENT_QUOTES); ?></span>
    </nav>

    <section class="product-detail-card">
        <div class="product-detail-gallery">
            <div class="detail-main-media">
                <img src="images/<?= htmlspecialchars($pImage, ENT_QUOTES); ?>" alt="<?= htmlspecialchars($pName, ENT_QUOTES); ?>">
            </div>
            <?php if (!empty($pVideo)): ?>
                <div class="detail-main-media">
                    <video controls preload="metadata" playsinline aria-label="Product video: <?= htmlspecialchars($pName, ENT_QUOTES); ?>">
                        <source src="videos/<?= htmlspecialchars($pVideo, ENT_QUOTES); ?>">
                        Your browser does not support video playback.
                    </video>
                </div>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <span class="detail-category"><?= htmlspecialchars($pCategory, ENT_QUOTES); ?></span>
            <h1><?= htmlspecialchars($pName, ENT_QUOTES); ?></h1>
            <div class="detail-price">KES <?= number_format($pPrice, 2); ?></div>

            <div class="detail-features">
                <h3>Highlights &amp; Specifications</h3>
                <ul class="product-description">
                    <?php if (!empty($descLines)): ?>
                        <?php foreach ($descLines as $line): ?>
                            <li><?= htmlspecialchars($line, ENT_QUOTES); ?></li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>Verified quality and ready for immediate dispatch.</li>
                        <li>Available for Cash on Delivery or secure card payment.</li>
                    <?php endif; ?>
                </ul>
            </div>

            <form method="get" action="Add_to_cart.php" class="detail-buy-form">
                <input type="hidden" name="id" value="<?= (int)$product['id']; ?>">
                <input type="hidden" name="return_to" value="product">
                <div class="qty-stepper">
                    <button type="button" onclick="const i=document.getElementById('detail-qty');i.value=Math.max(1,(parseInt(i.value,10)||1)-1);" aria-label="Decrease quantity">−</button>
                    <input type="number" id="detail-qty" name="qty" value="1" min="1" aria-label="Quantity">
                    <button type="button" onclick="const i=document.getElementById('detail-qty');i.value=(parseInt(i.value,10)||1)+1;" aria-label="Increase quantity">+</button>
                </div>
                <button type="submit" class="btn btn-primary btn-lg flex-1">Add to Cart</button>
            </form>

            <div class="detail-guarantees">
                <div>✓ Fast dispatch (24–48h)</div>
                <div>✓ Free delivery over KES 5,000</div>
                <div>✓ Cash on Delivery available</div>
                <div>✓ Secure Paystack payments</div>
            </div>
        </div>
    </section>

    <?php if (!empty($related)): ?>
        <section>
            <div class="catalog-header">
                <div class="catalog-title-group">
                    <h2>More in <?= htmlspecialchars($pCategory, ENT_QUOTES); ?></h2>
                    <p class="catalog-subtitle">Customers also explored these items.</p>
                </div>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $rel): ?>
                    <article class="product-card">
                        <div class="product-media">
                            <a href="product.php?id=<?= (int)$rel['id']; ?>">
                                <img src="images/<?= htmlspecialchars($rel['image'], ENT_QUOTES); ?>" alt="<?= htmlspecialchars($rel['name'], ENT_QUOTES); ?>" loading="lazy">
                            </a>
                            <div class="product-badges">
                                <span class="badge badge-category"><?= htmlspecialchars($rel['category'] ?? 'Other', ENT_QUOTES); ?></span>
                            </div>
                        </div>
                        <div class="product-body">
                            <h3 class="product-title">
                                <a href="product.php?id=<?= (int)$rel['id']; ?>"><?= htmlspecialchars($rel['name'], ENT_QUOTES); ?></a>
                            </h3>
                            <div class="product-footer">
                                <div class="price-row">
                                    <span class="price">KES <?= number_format((float)$rel['price'], 2); ?></span>
                                </div>
                                <div class="card-actions">
                                    <a href="Add_to_cart.php?id=<?= (int)$rel['id']; ?>" class="btn btn-primary">Add to Cart</a>
                                    <a href="product.php?id=<?= (int)$rel['id']; ?>" class="btn btn-secondary">Details</a>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
