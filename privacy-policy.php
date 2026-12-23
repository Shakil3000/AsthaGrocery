<?php
/**
 * Astha Grocery - Dedicated Privacy Policy Page
 */

declare(strict_types=1);

$pageTitle = 'Privacy Policy';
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
            <span>Privacy Policy</span>
        </nav>

        <article class="card" style="padding:2rem;max-width:860px;">
            <span class="hero-eyebrow">Customer Data &amp; Security</span>
            <h1 style="margin:0 0 0.75rem;color:var(--color-primary-dark);">Privacy Policy</h1>
            <p class="muted">Last updated: December 2026</p>
            <p>Astha Grocery respects your privacy and collects only the minimum information required to process your grocery orders: your name, email address, contact phone number, and delivery address.</p>
            <ul class="policy-list">
                <li><strong>Password Security:</strong> Account passwords are protected with one-way bcrypt hashing (<code>password_hash()</code>) and never stored in plain text.</li>
                <li><strong>No Online Card Data:</strong> Orders use Cash on Delivery (COD) only — no card, bKash, or banking credentials are collected or stored.</li>
                <li><strong>Browser Preferences:</strong> Your selected delivery area and wishlist preview items are stored locally in your browser (<code>localStorage</code>) and never shared with third parties.</li>
            </ul>

            <div class="hero-actions" style="margin-top:1.75rem;">
                <a href="<?= e(url('policy.php')) ?>" class="btn btn-outline">&larr; All Policies</a>
                <a href="<?= e(url('terms.php')) ?>" class="btn btn-primary">Terms &amp; Conditions &rarr;</a>
            </div>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
