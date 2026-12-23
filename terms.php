<?php
/**
 * Astha Grocery - Dedicated Terms & Conditions Page
 */

declare(strict_types=1);

$pageTitle = 'Terms & Conditions';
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
            <span>Terms &amp; Conditions</span>
        </nav>

        <article class="card" style="padding:2rem;max-width:860px;">
            <span class="hero-eyebrow">Store Agreement</span>
            <h1 style="margin:0 0 0.75rem;color:var(--color-primary-dark);">Terms &amp; Conditions</h1>
            <p class="muted">Last updated: December 2026</p>
            <p>By browsing or placing an order through Astha Grocery, you agree to the following simple terms:</p>
            <ul class="policy-list">
                <li><strong>Pricing &amp; Currency:</strong> All prices are shown in Bangladeshi Taka (৳) and verified server-side at checkout.</li>
                <li><strong>Live Stock Reservation:</strong> Available stock is checked and updated atomically inside a MySQL transaction when you place an order.</li>
                <li><strong>Payment Method:</strong> Cash on Delivery (COD) is the sole supported payment method. Please prepare the exact payable total displayed at order confirmation.</li>
                <li><strong>Account Accuracy:</strong> Please keep your password private and provide accurate phone and delivery address details.</li>
            </ul>

            <div class="hero-actions" style="margin-top:1.75rem;">
                <a href="<?= e(url('policy.php')) ?>" class="btn btn-outline">&larr; All Policies</a>
                <a href="<?= e(url('return-policy.php')) ?>" class="btn btn-primary">Return &amp; Refund Policy &rarr;</a>
            </div>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
