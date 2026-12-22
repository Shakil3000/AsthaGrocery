<?php
/**
 * Astha Grocery - Shared Storefront Footer Partial
 */

declare(strict_types=1);
?>
</main>

<div id="toast-region" class="toast-region" aria-live="polite" aria-atomic="true"></div>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h3><?= e(APP_NAME) ?></h3>
            <p>A lightweight, mobile-friendly online grocery store built for local communities in Bangladesh.</p>
            <p class="footer-note">Payment Method: Cash on Delivery (COD)</p>
        </div>

        <div>
            <h4>Shop</h4>
            <ul>
                <li><a href="<?= e(url('products.php')) ?>">All Products</a></li>
                <li><a href="<?= e(url('products.php?deal=1')) ?>">Daily Deals</a></li>
                <li><a href="<?= e(url('products.php?best_seller=1')) ?>">Best Sellers</a></li>
                <li><a href="<?= e(url('cart.php')) ?>">Shopping Cart</a></li>
            </ul>
        </div>

        <div>
            <h4>Account</h4>
            <ul>
                <li><a href="<?= e(url('login.php')) ?>">Sign In</a></li>
                <li><a href="<?= e(url('register.php')) ?>">Create Account</a></li>
                <li><a href="<?= e(url('orders.php')) ?>">Order History</a></li>
            </ul>
        </div>

        <div>
            <h4>Project Info</h4>
            <p>CSE 3210 — E-commerce &amp; Web Programming Lab</p>
            <p>Varendra University, Dept. of CSE</p>
            <p>Support: hello@asthagrocery.local</p>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Built with HTML5, CSS3, JavaScript, PHP &amp; MySQL.</p>
        </div>
    </div>
</footer>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
