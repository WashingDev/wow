<?php
session_start();
$pageTitle = 'Payment Cancelled — WOW Shop';
include 'header.php';
?>
<main class="page-content">
    <div class="status-card">
        <div class="status-icon warning" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
        </div>
        <h1>Payment Cancelled</h1>
        <p>Your payment was cancelled and your cart items are still saved if you'd like to try again.</p>
        <div class="center-actions">
            <a href="cart.php" class="btn btn-primary">Return to Cart</a>
            <a href="index.php" class="btn btn-secondary">Continue Shopping</a>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>
</body>
</html>
