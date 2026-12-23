<?php
/**
 * Astha Grocery - Dedicated Delivery Policy Page
 */

declare(strict_types=1);

$pageTitle = 'Delivery Policy';
$skipDbInHeader = true;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?= e(url('policy.php')) ?>">Policies</a>
            <span aria-hidden="true">/</span>
            <span>Delivery Policy</span>
        </nav>

        <article class="card" style="padding:2rem;max-width:860px;">
            <span class="hero-eyebrow">Doorstep Shipping</span>
            <h1 style="margin:0 0 0.75rem;color:var(--color-primary-dark);">Delivery Policy</h1>
            <p class="muted">Last updated: December 2026</p>
            <p>Fast, affordable doorstep grocery delivery across supported Dhaka zones and local neighborhoods.</p>

            <table class="spec-table" style="margin:1.25rem 0;">
                <tr><th>Standard Delivery Fee</th><td><?= e(format_bdt(DELIVERY_FEE)) ?></td></tr>
                <tr><th>Free Delivery Threshold</th><td>Orders of <?= e(format_bdt(FREE_DELIVERY_THRESHOLD)) ?> or more</td></tr>
                <tr><th>Delivery Hours</th><td>Daily, 9:00 AM &ndash; 10:00 PM (BST)</td></tr>
                <tr><th>Payment Method</th><td>Cash on Delivery (COD)</td></tr>
                <tr><th>Order Tracking</th><td>Check live status anytime on <a href="<?= e(url('orders.php')) ?>">My Orders</a></td></tr>
            </table>

            <div class="hero-actions" style="margin-top:1.75rem;">
                <a href="<?= e(url('policy.php')) ?>" class="btn btn-outline">&larr; All Policies</a>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary"><?= icon('cart', 16) ?> <span>Start Shopping</span></a>
            </div>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
