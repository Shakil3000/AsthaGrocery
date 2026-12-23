<?php
/**
 * Astha Grocery - Policies Hub Page (Links to all dedicated policy sub-pages)
 * Also redirects legacy ?tab=privacy|terms|returns|delivery links cleanly.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$tab = (string)($_GET['tab'] ?? '');
$redirectMap = [
    'privacy'  => 'privacy-policy.php',
    'terms'    => 'terms.php',
    'returns'  => 'return-policy.php',
    'delivery' => 'delivery-policy.php',
];
if (isset($redirectMap[$tab])) {
    header('Location: ' . url($redirectMap[$tab]), true, 302);
    exit;
}

$pageTitle = 'Store Policies';
$skipDbInHeader = true;
require_once __DIR__ . '/includes/header.php';

$policies = [
    [
        'href'  => 'privacy-policy.php',
        'icon'  => 'shield',
        'title' => 'Privacy Policy',
        'desc'  => 'How we protect your name, phone, address, and hashed passwords with zero card data storage.',
    ],
    [
        'href'  => 'terms.php',
        'icon'  => 'doc',
        'title' => 'Terms & Conditions',
        'desc'  => 'Pricing in BDT, live inventory reservation, COD payment terms, and account guidelines.',
    ],
    [
        'href'  => 'return-policy.php',
        'icon'  => 'refresh',
        'title' => 'Return & Refund Policy',
        'desc'  => 'On-the-spot freshness inspection, packaged item reporting, and pending order cancellation.',
    ],
    [
        'href'  => 'delivery-policy.php',
        'icon'  => 'truck',
        'title' => 'Delivery Policy',
        'desc'  => 'Delivery fee (' . format_bdt(DELIVERY_FEE) . '), free delivery over ' . format_bdt(FREE_DELIVERY_THRESHOLD) . ', hours, and tracking.',
    ],
];
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Policies</span>
        </nav>

        <div class="section-head">
            <div>
                <h1>Store Policies &amp; Customer Care</h1>
                <p class="muted" style="margin:0.2rem 0 0;font-size:0.92rem;">Choose a dedicated policy page below to read the full details.</p>
            </div>
            <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline btn-sm">
                <?= icon('headset', 15) ?> <span>Contact Support</span>
            </a>
        </div>

        <div class="info-grid">
            <?php foreach ($policies as $pol): ?>
                <a href="<?= e(url($pol['href'])) ?>" class="card" style="padding:1.5rem;display:flex;gap:1rem;align-items:flex-start;color:var(--color-text);text-decoration:none;">
                    <span class="trust-item-icon" style="width:44px;height:44px;"><?= icon($pol['icon'], 20) ?></span>
                    <div>
                        <h2 style="margin:0 0 0.35rem;font-size:1.15rem;color:var(--color-primary-dark);"><?= e($pol['title']) ?></h2>
                        <p class="muted" style="margin:0 0 0.65rem;font-size:0.9rem;"><?= e($pol['desc']) ?></p>
                        <span style="font-size:0.86rem;font-weight:700;color:var(--color-primary);">Read Policy <?= icon('arrow', 14) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="hero-actions" style="margin-top:1.75rem;">
            <a href="<?= e(url('products.php')) ?>" class="btn btn-primary"><?= icon('cart', 16) ?> <span>Browse Groceries</span></a>
            <a href="<?= e(url('index.php')) ?>" class="btn btn-outline">Back to Home</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
