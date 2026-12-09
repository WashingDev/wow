<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'WOW Shop — Modern Ecommerce';
$activeNav = $activeNav ?? '';
$headerSearch = $headerSearch ?? (isset($_GET['q']) ? trim($_GET['q']) : '');
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
$isLoggedIn = isset($_SESSION['user']);
$isAdmin = $isLoggedIn && $_SESSION['user'] === 'admin';
$usernameDisplay = $isLoggedIn ? ($_SESSION['username'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css'); ?>">
</head>
<body>
<div class="announcement-bar">
    <div class="container announcement-inner">
        <span>Free express delivery on orders over <strong>KES 5,000</strong></span>
        <span class="announcement-sep" aria-hidden="true">•</span>
        <span>Cash on Delivery, Mobile Money &amp; Secure Online Payments</span>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="brand-logo" aria-label="WOW Shop Home">
            <img class="brand-image" src="images/WOW Shopping Bag Logo.png" alt="WOW Shopping" width="1536" height="1024">
        </a>

        <form class="header-search" method="GET" action="index.php" role="search">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="search" name="q" placeholder="Search electronics, fashion, essentials..." value="<?= htmlspecialchars($headerSearch, ENT_QUOTES); ?>" aria-label="Search products">
            <button type="submit" class="header-search-btn">Search</button>
        </form>

        <button type="button" class="mobile-nav-toggle" id="mobile-nav-toggle" aria-controls="mobile-navigation" aria-expanded="false" aria-label="Open navigation">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <line x1="4" y1="6" x2="20" y2="6"></line>
                <line x1="4" y1="12" x2="20" y2="12"></line>
                <line x1="4" y1="18" x2="20" y2="18"></line>
            </svg>
        </button>

        <nav class="header-nav" id="mobile-navigation" aria-label="Primary navigation">
            <div class="mobile-nav-head">
                <span class="mobile-nav-title">Menu</span>
                <button type="button" class="mobile-nav-close" id="mobile-nav-close" aria-label="Close navigation">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <a href="index.php" class="nav-link <?= $activeNav === 'home' ? 'is-active' : ''; ?>">Shop</a>
            <a href="track_order.php" class="nav-link <?= $activeNav === 'track' ? 'is-active' : ''; ?>">Track Order</a>

            <?php if ($isAdmin): ?>
                <a href="admin.php" class="nav-link <?= $activeNav === 'admin' ? 'is-active' : ''; ?>">Admin</a>
                <a href="admin.php#orders" class="nav-link">Orders</a>
            <?php endif; ?>

            <?php if ($isLoggedIn): ?>
                <div class="user-pill" title="<?= htmlspecialchars($usernameDisplay, ENT_QUOTES); ?>">
                    <span class="user-avatar" aria-hidden="true"><?= strtoupper(substr($usernameDisplay ?: 'U', 0, 1)); ?></span>
                    <span class="user-name"><?= htmlspecialchars(explode('@', $usernameDisplay)[0] ?: $usernameDisplay, ENT_QUOTES); ?></span>
                </div>
                <a href="logout.php" class="btn btn-ghost btn-sm">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-ghost btn-sm <?= $activeNav === 'login' ? 'is-active' : ''; ?>">Sign in</a>
                <a href="register.php" class="btn btn-outline-light btn-sm <?= $activeNav === 'register' ? 'is-active' : ''; ?>">Join</a>
            <?php endif; ?>

            <a href="cart.php" class="cart-pill <?= $activeNav === 'cart' ? 'is-active' : ''; ?>" aria-label="Shopping Cart with <?= (int)$cartCount; ?> items">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <span>Cart</span>
                <span class="cart-badge" id="header-cart-count"><?= (int)$cartCount; ?></span>
            </a>
        </nav>
    </div>
</header>
<button type="button" class="mobile-nav-overlay" id="mobile-nav-overlay" aria-label="Close navigation" tabindex="-1"></button>

<script>
(function () {
    const toggle = document.getElementById('mobile-nav-toggle');
    const closeButton = document.getElementById('mobile-nav-close');
    const navigation = document.getElementById('mobile-navigation');
    const overlay = document.getElementById('mobile-nav-overlay');

    if (!toggle || !closeButton || !navigation || !overlay) return;

    function openNavigation() {
        document.body.classList.add('mobile-nav-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Close navigation');
        closeButton.focus();
    }

    function closeNavigation(returnFocus) {
        document.body.classList.remove('mobile-nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation');
        if (returnFocus) toggle.focus();
    }

    toggle.addEventListener('click', function () {
        document.body.classList.contains('mobile-nav-open') ? closeNavigation(false) : openNavigation();
    });
    closeButton.addEventListener('click', function () { closeNavigation(true); });
    overlay.addEventListener('click', function () { closeNavigation(true); });

    navigation.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () { closeNavigation(false); });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.body.classList.contains('mobile-nav-open')) {
            closeNavigation(true);
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 980) closeNavigation(false);
    });
})();
</script>
