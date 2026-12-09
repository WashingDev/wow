<?php
session_start();
$pageTitle = 'Checkout — WOW Shop';
include 'header.php';
?>
<main class="page-content">
    <div class="status-card">
        <div class="status-icon success" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
        </div>
        <h1>Checkout via Cart</h1>
        <p>Please review your shopping cart and delivery details to select a payment method.</p>
        <div class="center-actions">
            <a href="cart.php" class="btn btn-primary">Go to Cart</a>
            <a href="index.php" class="btn btn-secondary">Back to Store</a>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>
</body>
</html>
