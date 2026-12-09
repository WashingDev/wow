<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <a href="index.php" class="brand-logo footer-logo">
                <img class="brand-image footer-brand-image" src="images/WOW Shopping Bag Logo.png" alt="WOW Shopping" width="1536" height="1024">
            </a>
            <p class="footer-desc">Curated electronics, footwear, apparel, and everyday essentials delivered across Kenya with transparent pricing and trusted checkout.</p>
            <div class="footer-badges">
                <span class="footer-pill">Verified Quality</span>
                <span class="footer-pill">Fast Dispatch</span>
                <span class="footer-pill">Secure Payments</span>
            </div>
        </div>

        <div class="footer-section">
            <h3>Categories</h3>
            <nav aria-label="Category links">
                <a href="index.php?category=Electronics">Electronics</a>
                <a href="index.php?category=Clothes">Clothes</a>
                <a href="index.php?category=Shoes">Shoes</a>
                <a href="index.php?category=Accessories">Accessories</a>
                <a href="index.php?category=Home">Home &amp; Living</a>
            </nav>
        </div>

        <div class="footer-section">
            <h3>Quick Links</h3>
            <nav aria-label="Footer navigation">
                <a href="index.php">All Products</a>
                <a href="track_order.php">Track Order</a>
                <a href="cart.php">Shopping Cart</a>
                <a href="login.php">My Account</a>
                <a href="register.php">Create Account</a>
            </nav>
        </div>

        <div class="footer-section">
            <h3>Customer Support</h3>
            <p>Email: <a href="mailto:support@myshop.co.ke">support@myshop.co.ke</a></p>
            <p>Phone: <a href="tel:+254700000000">+254 700 000 000</a></p>
            <p>Mon–Sat: 8:00 AM – 6:00 PM EAT</p>
            <form class="newsletter-form" onsubmit="event.preventDefault(); const msg = this.nextElementSibling; msg.hidden = false; this.reset();">
                <input type="email" placeholder="Get new arrival alerts" aria-label="Email for newsletter" required>
                <button type="submit" class="btn btn-primary btn-sm">Join</button>
            </form>
            <p class="newsletter-feedback" hidden>Thanks for subscribing! We'll keep you updated.</p>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?= date('Y'); ?> WOW Shop. All rights reserved.</p>
            <p class="footer-meta">Prices in Kenyan Shillings (KES)</p>
        </div>
    </div>
</footer>
