<?php
$pageTitle = 'WOW Shop — Curated Tech, Fashion & Essentials';
$activeNav = 'home';
$searchVal = isset($_GET['q']) ? trim($_GET['q']) : '';
$sortVal = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$categoryVal = isset($_GET['category']) ? trim($_GET['category']) : '';
$categories = ['Clothes', 'Shoes', 'Electronics', 'Accessories', 'Home', 'Beauty', 'Sports', 'Other'];
$productsList = [];
while ($row = $result->fetch_assoc()) {
    $productsList[] = $row;
}
$resultCount = count($productsList);
$isFiltering = ($searchVal !== '' || $categoryVal !== '');
$categoryCounts = $categoryCounts ?? [];
$totalCatalogCount = $totalCatalogCount ?? $resultCount;

include 'header.php';
?>

<main class="page-content">
    <?php if (isset($_GET['added'])): ?>
        <div class="toast success" id="cart-added-toast" role="status">
            <span>Product added to your cart.</span>
            <a href="cart.php" class="btn btn-primary btn-sm">View Cart →</a>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="toast error" role="alert"><?= htmlspecialchars($_GET['error'], ENT_QUOTES); ?></div>
    <?php endif; ?>

    <?php if (!$isFiltering): ?>
        <section class="hero-banner" aria-label="Featured Storefront">
            <div>
                <div class="hero-eyebrow">
                    <span class="hero-eyebrow-dot" aria-hidden="true"></span>
                    New Season Storefront
                </div>
                <h1>Modern essentials, tech &amp; style delivered fast.</h1>
                <p>Explore curated laptops, smartphones, audio gear, apparel, and everyday products with transparent KES pricing and flexible payment options.</p>
                <div class="hero-actions">
                    <a href="#catalog" class="btn btn-primary btn-lg">Shop Catalog</a>
                    <a href="cart.php" class="btn btn-outline-light btn-lg">View Cart (<?= (int)$cartCount; ?>)</a>
                </div>
            </div>
            <div class="hero-stats-grid">
                <div class="hero-stat-card">
                    <strong><?= (int)$totalCatalogCount; ?>+</strong>
                    <span>Curated Products</span>
                </div>
                <div class="hero-stat-card">
                    <strong>24–48h</strong>
                    <span>Fast Dispatch</span>
                </div>
                <div class="hero-stat-card">
                    <strong>COD &amp; Card</strong>
                    <span>Flexible Checkout</span>
                </div>
                <div class="hero-stat-card">
                    <strong>100%</strong>
                    <span>Verified Quality</span>
                </div>
            </div>
        </section>

        <section class="trust-strip" aria-label="Store guarantees">
            <div class="trust-item">
                <span class="trust-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                </span>
                <div>
                    <h3>Express Delivery</h3>
                    <p>Free over KES 5,000</p>
                </div>
            </div>
            <div class="trust-item">
                <span class="trust-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </span>
                <div>
                    <h3>Secure Payments</h3>
                    <p>Paystack &amp; COD</p>
                </div>
            </div>
            <div class="trust-item">
                <span class="trust-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                </span>
                <div>
                    <h3>Quality Assured</h3>
                    <p>Inspected before ship</p>
                </div>
            </div>
            <div class="trust-item">
                <span class="trust-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                </span>
                <div>
                    <h3>Local Support</h3>
                    <p>Mon–Sat 8am–6pm</p>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section id="catalog">
        <div class="catalog-header">
            <div class="catalog-title-group">
                <h2><?= $categoryVal !== '' ? htmlspecialchars($categoryVal, ENT_QUOTES) : ($searchVal !== '' ? 'Search Results' : 'Explore Products'); ?></h2>
                <p class="catalog-subtitle">
                    <?php if ($searchVal !== ''): ?>
                        Results for “<?= htmlspecialchars($searchVal, ENT_QUOTES); ?>”
                    <?php else: ?>
                        Browse our latest collection and add favorites straight to your cart.
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($isFiltering): ?>
                <a href="index.php" class="btn btn-secondary btn-sm">Clear Filters</a>
            <?php endif; ?>
        </div>

        <div class="category-pills" role="navigation" aria-label="Filter by category">
            <a href="index.php?sort=<?= urlencode($sortVal); ?><?= $searchVal !== '' ? '&q=' . urlencode($searchVal) : ''; ?>"
               class="category-pill <?= $categoryVal === '' ? 'is-active' : ''; ?>">
                All <span class="category-pill-count"><?= (int)$totalCatalogCount; ?></span>
            </a>
            <?php foreach ($categories as $categoryOption):
                $catCount = $categoryCounts[$categoryOption] ?? 0;
                if ($catCount === 0 && $categoryVal !== $categoryOption) {
                    continue;
                }
            ?>
                <a href="index.php?category=<?= urlencode($categoryOption); ?>&sort=<?= urlencode($sortVal); ?><?= $searchVal !== '' ? '&q=' . urlencode($searchVal) : ''; ?>"
                   class="category-pill <?= $categoryVal === $categoryOption ? 'is-active' : ''; ?>">
                    <?= htmlspecialchars($categoryOption, ENT_QUOTES); ?>
                    <span class="category-pill-count"><?= (int)$catCount; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="toolbar">
            <form class="search-form" method="GET" action="index.php" role="search">
                <?php if ($categoryVal !== ''): ?>
                    <input type="hidden" name="category" value="<?= htmlspecialchars($categoryVal, ENT_QUOTES); ?>">
                <?php endif; ?>
                <?php if ($sortVal !== ''): ?>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sortVal, ENT_QUOTES); ?>">
                <?php endif; ?>
                <input type="search" name="q" placeholder="Search by product name, category, or feature..." value="<?= htmlspecialchars($searchVal, ENT_QUOTES); ?>" aria-label="Search catalog">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <div class="toolbar-right">
                <span class="results-count"><?= $resultCount; ?> <?= $resultCount === 1 ? 'product' : 'products'; ?></span>
                <form class="sort-box" method="GET" action="index.php" id="filter-controls-form">
                    <input type="hidden" name="q" value="<?= htmlspecialchars($searchVal, ENT_QUOTES); ?>">
                    <label for="category-filter">Category</label>
                    <select id="category-filter" name="category" onchange="this.form.submit()">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $categoryOption): ?>
                            <option value="<?= htmlspecialchars($categoryOption, ENT_QUOTES); ?>" <?= $categoryVal === $categoryOption ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($categoryOption, ENT_QUOTES); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="sort">Sort</label>
                    <select id="sort" name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $sortVal === 'newest' ? 'selected' : ''; ?>>Newest</option>
                        <option value="price_asc" <?= $sortVal === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sortVal === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name_asc" <?= $sortVal === 'name_asc' ? 'selected' : ''; ?>>Name: A–Z</option>
                    </select>
                </form>
            </div>
        </div>

        <?php if ($resultCount === 0): ?>
            <div class="empty-state">
                <div class="empty-state-icon" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </div>
                <h3>No matching products found</h3>
                <p>Try adjusting your search keywords or resetting the category filter.</p>
                <a href="index.php" class="btn btn-primary">Reset All Filters</a>
            </div>
        <?php else: ?>
            <div class="product-grid" role="list">
                <?php foreach ($productsList as $row):
                    $pid = (int)$row['id'];
                    $pName = $row['name'] ?? '';
                    $pCat = $row['category'] ?? 'Other';
                    $pPrice = (float)$row['price'];
                    $pImg = $row['image'] ?? '';
                    $pVideo = $row['video'] ?? '';
                    $pDesc = trim($row['description'] ?? '');
                    $descLines = $pDesc !== '' ? array_values(array_filter(array_map('trim', preg_split('/\R/', $pDesc)))) : [];
                ?>
                    <article class="product-card" role="listitem">
                        <div class="product-media">
                            <a href="product.php?id=<?= $pid; ?>" aria-label="View <?= htmlspecialchars($pName, ENT_QUOTES); ?>">
                                <img src="images/<?= htmlspecialchars($pImg, ENT_QUOTES); ?>" alt="<?= htmlspecialchars($pName, ENT_QUOTES); ?>" loading="lazy">
                            </a>

                            <div class="product-badges">
                                <span class="badge badge-category"><?= htmlspecialchars($pCat, ENT_QUOTES); ?></span>
                                <?php if (!empty($pVideo)): ?>
                                    <span class="badge badge-video">▶ Video</span>
                                <?php endif; ?>
                            </div>

                            <button type="button"
                                    class="wishlist-btn"
                                    data-wishlist-id="<?= $pid; ?>"
                                    aria-label="Save <?= htmlspecialchars($pName, ENT_QUOTES); ?> to wishlist"
                                    aria-pressed="false">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                            </button>

                            <button type="button"
                                    class="quick-view-trigger"
                                    data-quick-view
                                    data-id="<?= $pid; ?>"
                                    data-name="<?= htmlspecialchars($pName, ENT_QUOTES); ?>"
                                    data-category="<?= htmlspecialchars($pCat, ENT_QUOTES); ?>"
                                    data-price="KES <?= number_format($pPrice, 2); ?>"
                                    data-image="images/<?= htmlspecialchars($pImg, ENT_QUOTES); ?>"
                                    data-video="<?= !empty($pVideo) ? 'videos/' . htmlspecialchars($pVideo, ENT_QUOTES) : ''; ?>"
                                    data-description="<?= htmlspecialchars($pDesc, ENT_QUOTES); ?>">
                                Quick View
                            </button>
                        </div>

                        <div class="product-body">
                            <h3 class="product-title">
                                <a href="product.php?id=<?= $pid; ?>"><?= htmlspecialchars($pName, ENT_QUOTES); ?></a>
                            </h3>

                            <?php if (!empty($descLines)): ?>
                                <ul class="product-description">
                                    <?php foreach (array_slice($descLines, 0, 3) as $point): ?>
                                        <li><?= htmlspecialchars($point, ENT_QUOTES); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <div class="product-footer">
                                <div class="price-row">
                                    <span class="price">KES <?= number_format($pPrice, 2); ?></span>
                                    <span class="price-note">In stock</span>
                                </div>
                                <div class="card-actions">
                                    <a href="Add_to_cart.php?id=<?= $pid; ?>" class="btn btn-primary">Add to Cart</a>
                                    <a href="product.php?id=<?= $pid; ?>" class="btn btn-secondary">Details</a>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<!-- Quick View Modal -->
<div class="modal-backdrop" id="quick-view-modal" role="dialog" aria-modal="true" aria-labelledby="qv-title">
    <div class="modal-dialog">
        <button type="button" class="modal-close" id="qv-close" aria-label="Close quick view">&times;</button>
        <div class="modal-media">
            <img id="qv-image" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Product preview">
            <video id="qv-video" controls preload="metadata" playsinline hidden></video>
        </div>
        <div class="modal-body">
            <span class="detail-category" id="qv-category"></span>
            <h2 id="qv-title"></h2>
            <div class="detail-price" id="qv-price"></div>
            <ul class="product-description" id="qv-description"></ul>
            <form method="get" action="Add_to_cart.php" class="detail-buy-form mt-auto">
                <input type="hidden" name="id" id="qv-id" value="">
                <div class="qty-stepper">
                    <button type="button" id="qv-dec" aria-label="Decrease quantity">−</button>
                    <input type="number" name="qty" id="qv-qty" value="1" min="1" aria-label="Quantity">
                    <button type="button" id="qv-inc" aria-label="Increase quantity">+</button>
                </div>
                <button type="submit" class="btn btn-primary flex-1">Add to Cart</button>
            </form>
            <a href="#" id="qv-full-link" class="btn btn-secondary btn-block">View Full Product Page</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
// Toast auto-dismiss
const addedToast = document.getElementById('cart-added-toast');
if (addedToast) {
    window.setTimeout(() => {
        addedToast.classList.add('is-fading');
        window.setTimeout(() => addedToast.remove(), 450);
    }, 3500);
}

// Wishlist persistence (localStorage)
const wishlistKey = 'wowshop_wishlist';
const getWishlist = () => {
    try { return JSON.parse(localStorage.getItem(wishlistKey) || '[]'); }
    catch { return []; }
};
const syncWishlistUI = () => {
    const saved = new Set(getWishlist().map(String));
    document.querySelectorAll('[data-wishlist-id]').forEach(btn => {
        const active = saved.has(btn.dataset.wishlistId);
        btn.classList.toggle('is-saved', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
};
document.querySelectorAll('[data-wishlist-id]').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.wishlistId;
        const list = getWishlist().map(String);
        const idx = list.indexOf(id);
        if (idx === -1) list.push(id);
        else list.splice(idx, 1);
        localStorage.setItem(wishlistKey, JSON.stringify(list));
        syncWishlistUI();
    });
});
syncWishlistUI();

// Quick View Modal
const modal = document.getElementById('quick-view-modal');
const qvClose = document.getElementById('qv-close');
const qvImage = document.getElementById('qv-image');
const qvVideo = document.getElementById('qv-video');
const qvCategory = document.getElementById('qv-category');
const qvTitle = document.getElementById('qv-title');
const qvPrice = document.getElementById('qv-price');
const qvDescription = document.getElementById('qv-description');
const qvId = document.getElementById('qv-id');
const qvQty = document.getElementById('qv-qty');
const qvFullLink = document.getElementById('qv-full-link');

const closeModal = () => {
    modal.classList.remove('is-open');
    qvVideo.pause();
};

document.querySelectorAll('[data-quick-view]').forEach(btn => {
    btn.addEventListener('click', () => {
        qvId.value = btn.dataset.id;
        qvTitle.textContent = btn.dataset.name;
        qvCategory.textContent = btn.dataset.category;
        qvPrice.textContent = btn.dataset.price;
        qvImage.src = btn.dataset.image;
        qvImage.alt = btn.dataset.name;
        qvQty.value = 1;
        qvFullLink.href = 'product.php?id=' + encodeURIComponent(btn.dataset.id);

        if (btn.dataset.video) {
            qvVideo.src = btn.dataset.video;
            qvVideo.hidden = false;
        } else {
            qvVideo.removeAttribute('src');
            qvVideo.hidden = true;
        }

        qvDescription.innerHTML = '';
        const lines = (btn.dataset.description || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
        if (lines.length === 0) {
            const li = document.createElement('li');
            li.textContent = 'Quality checked and ready for fast delivery.';
            qvDescription.appendChild(li);
        } else {
            lines.forEach(line => {
                const li = document.createElement('li');
                li.textContent = line;
                qvDescription.appendChild(li);
            });
        }

        modal.classList.add('is-open');
        qvClose.focus();
    });
});

qvClose.addEventListener('click', closeModal);
modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal(); });

document.getElementById('qv-dec').addEventListener('click', () => {
    qvQty.value = Math.max(1, (parseInt(qvQty.value, 10) || 1) - 1);
});
document.getElementById('qv-inc').addEventListener('click', () => {
    qvQty.value = (parseInt(qvQty.value, 10) || 1) + 1;
});
</script>
</body>
</html>
