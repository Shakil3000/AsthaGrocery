<?php
/**
 * Astha Grocery - Dark Forest Green 5-Column Footer (with Policies Menu) + Drawers/Modals
 */

declare(strict_types=1);
?>
</main>

<!-- Wishlist Slide-Out Drawer (localStorage demo state) -->
<div class="overlay-backdrop" id="wishlist-drawer" role="dialog" aria-modal="true" aria-labelledby="wishlist-title">
    <div class="drawer-panel">
        <div class="drawer-head">
            <h2 id="wishlist-title">Saved Wishlist</h2>
            <button type="button" class="icon-close-btn" data-close-modal="wishlist-drawer" aria-label="Close wishlist">
                <?= icon('close', 16) ?>
            </button>
        </div>
        <div class="drawer-body" id="wishlist-body">
            <p class="muted">Loading saved items...</p>
        </div>
    </div>
</div>

<!-- Delivery Location Picker Modal (localStorage) -->
<div class="overlay-backdrop modal-center" id="location-modal" role="dialog" aria-modal="true" aria-labelledby="location-title">
    <div class="modal-card">
        <div class="drawer-head">
            <h2 id="location-title">Choose Delivery Area</h2>
            <button type="button" class="icon-close-btn" data-close-modal="location-modal" aria-label="Close location picker">
                <?= icon('close', 16) ?>
            </button>
        </div>
        <div class="drawer-body">
            <p class="muted" style="margin:0;font-size:0.88rem;">Select your area to personalize delivery info (demo preference saved in your browser).</p>
            <div class="area-list" id="area-list">
                <?php
                $areas = [
                    'Dhaka, Bangladesh', 'Dhanmondi, Dhaka', 'Mirpur, Dhaka',
                    'Uttara, Dhaka', 'Gulshan, Dhaka', 'Banani, Dhaka',
                    'Mohammadpur, Dhaka', 'Rajshahi, Bangladesh',
                ];
                foreach ($areas as $area):
                ?>
                    <button type="button" class="area-option" data-select-area="<?= e($area) ?>"><?= e($area) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rewards Program Info Modal (Preview / Coming Soon) -->
<div class="overlay-backdrop modal-center" id="rewards-modal" role="dialog" aria-modal="true" aria-labelledby="rewards-title">
    <div class="modal-card">
        <div class="drawer-head">
            <h2 id="rewards-title">Astha Rewards Program</h2>
            <button type="button" class="icon-close-btn" data-close-modal="rewards-modal" aria-label="Close rewards modal">
                <?= icon('close', 16) ?>
            </button>
        </div>
        <div class="drawer-body">
            <div class="cod-box" style="margin:0;">
                <strong>Coming Soon (UI Preview)</strong>
                <p>Earn points on every grocery order and unlock exclusive discounts. Loyalty points and promo codes are planned for a future release.</p>
            </div>
            <button type="button" class="btn btn-primary btn-block" data-close-modal="rewards-modal">Got it</button>
        </div>
    </div>
</div>

<div id="toast-region" class="toast-region" aria-live="polite" aria-atomic="true"></div>

<footer class="site-footer">
    <div class="container footer-grid footer-grid-5">
        <div class="footer-brand">
            <a href="<?= e(url('index.php')) ?>" class="brand">
                <span class="brand-leaf"><?= icon('leaf', 22) ?></span>
                <span class="brand-wordmark">
                    <strong>Astha</strong>
                    <small>grocery.com</small>
                </span>
            </a>
            <p>Fresh Food &middot; Better Life. Affordable everyday groceries delivered locally with simple Cash on Delivery.</p>
            <div class="social-row" aria-label="Social and contact links">
                <a href="<?= e(url('contact.php')) ?>" aria-label="Facebook page">f</a>
                <a href="<?= e(url('contact.php')) ?>" aria-label="Instagram page">ig</a>
                <a href="<?= e(url('contact.php')) ?>" aria-label="YouTube channel">yt</a>
            </div>
        </div>

        <div>
            <h4>Quick Links</h4>
            <ul>
                <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                <li><a href="<?= e(url('products.php')) ?>">Shop All</a></li>
                <li><a href="<?= e(url('deals.php')) ?>">Daily Deals</a></li>
                <li><a href="<?= e(url('best-sellers.php')) ?>">Best Sellers</a></li>
                <li><a href="<?= e(url('about.php')) ?>">About Us</a></li>
                <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
            </ul>
        </div>

        <div>
            <h4>Categories</h4>
            <ul>
                <li><a href="<?= e(url('products.php?category=fresh-fruits')) ?>">Fresh Fruits</a></li>
                <li><a href="<?= e(url('products.php?category=vegetables')) ?>">Vegetables</a></li>
                <li><a href="<?= e(url('products.php?category=dairy-eggs')) ?>">Dairy &amp; Eggs</a></li>
                <li><a href="<?= e(url('products.php?category=rice-dal-oil')) ?>">Rice, Dal &amp; Oil</a></li>
                <li><a href="<?= e(url('products.php?category=meat-fish')) ?>">Meat &amp; Fish</a></li>
                <li><a href="<?= e(url('products.php?category=household-care')) ?>">Household Care</a></li>
            </ul>
        </div>

        <div>
            <h4>Policies &amp; Help</h4>
            <ul>
                <li><a href="<?= e(url('privacy-policy.php')) ?>">Privacy Policy</a></li>
                <li><a href="<?= e(url('terms.php')) ?>">Terms &amp; Conditions</a></li>
                <li><a href="<?= e(url('return-policy.php')) ?>">Return &amp; Refund Policy</a></li>
                <li><a href="<?= e(url('delivery-policy.php')) ?>">Delivery Policy</a></li>
                <li><a href="<?= e(url('orders.php')) ?>">Track Order</a></li>
                <li><a href="<?= e(url('login.php')) ?>">My Account</a></li>
            </ul>
        </div>

        <div>
            <h4>Get In Touch</h4>
            <ul class="footer-contact-list">
                <li><?= icon('phone', 16) ?> <span>+880 1700-000000</span></li>
                <li><?= icon('mail', 16) ?> <span>support@asthagrocery.local</span></li>
                <li><?= icon('pin', 16) ?> <span>Dhaka, Bangladesh</span></li>
            </ul>
            <p class="footer-cod-badge"><?= icon('shield', 14) ?> <span>Cash on Delivery (COD)</span></p>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
            <div class="footer-legal">
                <a href="<?= e(url('privacy-policy.php')) ?>">Privacy Policy</a>
                <a href="<?= e(url('terms.php')) ?>">Terms &amp; Conditions</a>
                <a href="<?= e(url('return-policy.php')) ?>">Returns</a>
                <a href="<?= e(url('delivery-policy.php')) ?>">Delivery</a>
                <a href="<?= e(url('contact.php')) ?>">Help</a>
            </div>
        </div>
    </div>
</footer>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
