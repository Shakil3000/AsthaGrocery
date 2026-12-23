<?php
/**
 * Astha Grocery - Dedicated Daily Deals Page
 */

declare(strict_types=1);

$pageTitle = 'Daily Deals';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/components.php';

$deals = db()->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND (p.is_daily_deal = 1 OR (p.discount_price IS NOT NULL AND p.discount_price < p.price))
     ORDER BY (CASE WHEN p.discount_price IS NOT NULL AND p.discount_price < p.price THEN (p.price - p.discount_price) / p.price ELSE 0 END) DESC, p.updated_at DESC'
)->fetchAll();

$dealsStripImg = is_file(APP_ROOT . '/assets/images/theme/daily-deals-strip.jpg')
    ? url('assets/images/theme/daily-deals-strip.jpg')
    : '';

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Daily Deals</span>
        </nav>

        <div class="deals-strip" style="margin-bottom:1.75rem;">
            <?php if ($dealsStripImg !== ''): ?>
                <img src="<?= e($dealsStripImg) ?>" alt="" loading="eager">
            <?php endif; ?>
            <div class="deals-strip-copy">
                <h1 style="margin:0 0 0.35rem;font-size:clamp(1.6rem,3vw,2.2rem);color:#fff;">Today&rsquo;s Daily Deals</h1>
                <p>Save up to 50% on fresh produce, dairy, and everyday pantry essentials before midnight.</p>
                <div class="countdown-group" data-countdown-midnight aria-label="Time left for today's deals">
                    <span class="countdown-chip" style="background:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.35);"><strong data-cd="hrs">12</strong><small>Hrs</small></span>
                    <span class="countdown-chip" style="background:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.35);"><strong data-cd="mins">00</strong><small>Mins</small></span>
                    <span class="countdown-chip" style="background:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.35);"><strong data-cd="secs">00</strong><small>Secs</small></span>
                </div>
            </div>
            <div class="discount-burst" aria-label="Up to 50% off">
                <div><span>Up to</span><strong>50%</strong><span>OFF</span></div>
            </div>
        </div>

        <div class="section-head">
            <h2 style="margin:0;"><?= count($deals) ?> Discounted Item<?= count($deals) === 1 ? '' : 's' ?></h2>
            <a href="<?= e(url('products.php')) ?>" class="section-link">Browse All Products <?= icon('arrow', 15) ?></a>
        </div>

        <?php if (empty($deals)): ?>
            <div class="empty-state">
                <h3>No active deals right now</h3>
                <p>Check back soon or browse our full grocery catalog.</p>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Shop All Products</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($deals as $product): ?>
                    <?php render_product_card($product, ['variant' => 'deal', 'badge_mode' => 'discount']); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
