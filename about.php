<?php
/**
 * Astha Grocery - About Us Page
 */

declare(strict_types=1);

$pageTitle = 'About Us';
$skipDbInHeader = true;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>About Us</span>
        </nav>

        <div class="card" style="padding:2rem;">
            <span class="hero-eyebrow">Our Story</span>
            <h1 style="margin:0 0 0.75rem;color:var(--color-primary-dark);">Fresh Food, Better Life with Astha Grocery</h1>
            <p class="muted" style="max-width:720px;line-height:1.65;">
                Astha Grocery brings everyday essentials straight from trusted local markets and farms to your doorstep across Bangladesh. Whether you are stocking up on rice, dal, and cooking oil or picking out fresh seasonal fruits and vegetables, we make online grocery shopping simple, reliable, and transparent.
            </p>
            <p class="muted" style="max-width:720px;line-height:1.65;">
                We built our store around what matters most to busy households: hand-checked quality, honest prices with no hidden charges, and convenient Cash on Delivery (COD) right at your door.
            </p>

            <h2 style="margin-top:2rem;color:var(--color-primary-dark);">Why Shop With Us</h2>
            <div class="team-grid">
                <div class="team-card">
                    <strong>Farm-Fresh Quality</strong>
                    <p class="muted" style="margin:0.45rem 0 0;font-size:0.88rem;line-height:1.55;">Every fruit, vegetable, dairy, and pantry item is checked for freshness and careful packing before it leaves for your kitchen.</p>
                </div>
                <div class="team-card">
                    <strong>Transparent Pricing</strong>
                    <p class="muted" style="margin:0.45rem 0 0;font-size:0.88rem;line-height:1.55;">Clear everyday prices, honest deals, and an itemized order total so you always know exactly what you are paying for.</p>
                </div>
                <div class="team-card">
                    <strong>Cash on Delivery &amp; Care</strong>
                    <p class="muted" style="margin:0.45rem 0 0;font-size:0.88rem;line-height:1.55;">Order online in minutes, track your delivery status easily, and pay conveniently with Cash on Delivery when your groceries arrive.</p>
                </div>
            </div>

            <div class="hero-actions" style="margin-top:1.75rem;">
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary"><?= icon('cart', 16) ?> <span>Browse Groceries</span></a>
                <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline"><?= icon('headset', 16) ?> <span>Contact Us</span></a>
                <a href="<?= e(url('policy.php')) ?>" class="btn btn-outline"><?= icon('doc', 16) ?> <span>Store Policies</span></a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
