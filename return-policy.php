<?php
/**
 * Astha Grocery - Dedicated Return & Refund Policy Page
 */

declare(strict_types=1);

$pageTitle = 'Return & Refund Policy';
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
            <span>Return &amp; Refund</span>
        </nav>

        <article class="card" style="padding:2rem;max-width:860px;">
            <span class="hero-eyebrow">Freshness Guarantee</span>
            <h1 style="margin:0 0 0.75rem;color:var(--color-primary-dark);">Return &amp; Refund Policy</h1>
            <p class="muted">Last updated: December 2026</p>
            <p>We want every grocery order delivered to your door to be fresh, complete, and accurate.</p>
            <ul class="policy-list">
                <li><strong>Fresh Produce Inspection:</strong> Inspect fruits, vegetables, dairy, meat, and fish upon delivery. Damaged or spoiled items may be refused on the spot with zero charge.</li>
                <li><strong>Packaged Groceries:</strong> Unopened packaged goods with seal issues may be reported within 24 hours via our <a href="<?= e(url('contact.php')) ?>">Contact page</a> for replacement or adjustment.</li>
                <li><strong>Order Cancellation:</strong> Orders in <em>Pending</em> status may be cancelled before dispatch by contacting support with your order number (<code>AST-...</code>).</li>
                <li><strong>Refunds (COD):</strong> Because orders are paid in cash upon delivery, any approved adjustment is deducted immediately at delivery or settled on your next order.</li>
            </ul>

            <div class="hero-actions" style="margin-top:1.75rem;">
                <a href="<?= e(url('policy.php')) ?>" class="btn btn-outline">&larr; All Policies</a>
                <a href="<?= e(url('delivery-policy.php')) ?>" class="btn btn-primary">Delivery Policy &rarr;</a>
            </div>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
