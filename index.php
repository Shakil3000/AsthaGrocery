<?php
/**
 * Astha Grocery - Home Page
 * Sections: Hero, Categories, Daily Deals, Best Sellers, Fresh Arrivals
 */

declare(strict_types=1);

$pageTitle = 'Fresh Online Grocery Store';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$categories = db()->query(
    'SELECT id, name, slug, description, image_url
     FROM categories
     WHERE is_active = 1
     ORDER BY name ASC
     LIMIT 8'
)->fetchAll();

$dailyDeals = db()->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_daily_deal = 1
     ORDER BY p.updated_at DESC
     LIMIT 8'
)->fetchAll();

$bestSellers = db()->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_best_seller = 1
     ORDER BY p.id ASC
     LIMIT 8'
)->fetchAll();

require_once __DIR__ . '/includes/header.php';

/** Reusable compact product card renderer. */
function render_product_card(array $product): void
{
    $effPrice = effective_price($product);
    $discount = discount_percent($product);
    $inStock = (int)$product['stock_qty'] > 0;
    ?>
    <article class="product-card">
        <a href="<?= e(url('product.php?slug=' . urlencode($product['slug']))) ?>" class="product-thumb">
            <img src="<?= e(product_image($product['image_url'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
            <?php if ($discount > 0): ?>
                <span class="badge badge-deal">-<?= $discount ?>%</span>
            <?php elseif (!$inStock): ?>
                <span class="badge badge-muted">Out of stock</span>
            <?php elseif (!empty($product['is_best_seller'])): ?>
                <span class="badge badge-best">Best Seller</span>
            <?php endif; ?>
        </a>
        <div class="product-body">
            <span class="product-meta"><?= e($product['category_name'] ?? 'Grocery') ?> &middot; <?= e($product['unit']) ?></span>
            <h3 class="product-title">
                <a href="<?= e(url('product.php?slug=' . urlencode($product['slug']))) ?>"><?= e($product['name']) ?></a>
            </h3>
            <div class="product-price-row">
                <span class="price-current"><?= e(format_bdt($effPrice)) ?></span>
                <?php if ($discount > 0): ?>
                    <span class="price-old"><?= e(format_bdt((float)$product['price'])) ?></span>
                <?php endif; ?>
            </div>
            <form action="<?= e(url('cart.php')) ?>" method="post" class="add-to-cart-form" data-ajax-cart>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-primary btn-block" <?= $inStock ? '' : 'disabled' ?>>
                    <?= $inStock ? 'Add to Cart' : 'Out of Stock' ?>
                </button>
            </form>
        </div>
    </article>
    <?php
}
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="eyebrow">Local &middot; Affordable &middot; Fast Delivery</span>
            <h1>Fresh groceries delivered to your doorstep</h1>
            <p>Browse daily deals, farm-fresh produce, dairy, rice, and household essentials from trusted local sellers — pay easily with Cash on Delivery.</p>
            <div class="hero-actions">
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary btn-lg">Shop Now</a>
                <a href="<?= e(url('products.php?deal=1')) ?>" class="btn btn-outline btn-lg">View Daily Deals</a>
            </div>
        </div>
        <div class="hero-highlights" aria-label="Store highlights">
            <div class="highlight-card">
                <strong>Fast Delivery</strong>
                <span>Free over <?= e(format_bdt(FREE_DELIVERY_THRESHOLD)) ?></span>
            </div>
            <div class="highlight-card">
                <strong>Cash on Delivery</strong>
                <span>Simple, trusted checkout</span>
            </div>
            <div class="highlight-card">
                <strong>Daily Deals</strong>
                <span>Updated fresh every day</span>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Shop by Category</h2>
            <a href="<?= e(url('products.php')) ?>" class="section-link">Browse all &rarr;</a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(url('products.php?category=' . urlencode($cat['slug']))) ?>" class="category-card">
                    <span class="category-icon" aria-hidden="true"><?= e(strtoupper(substr($cat['name'], 0, 1))) ?></span>
                    <span class="category-name"><?= e($cat['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($dailyDeals)): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Daily Deals</h2>
            <a href="<?= e(url('products.php?deal=1')) ?>" class="section-link">See all deals &rarr;</a>
        </div>
        <div class="product-grid">
            <?php foreach ($dailyDeals as $product): ?>
                <?php render_product_card($product); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($bestSellers)): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Best Sellers</h2>
            <a href="<?= e(url('products.php?best_seller=1')) ?>" class="section-link">See all &rarr;</a>
        </div>
        <div class="product-grid">
            <?php foreach ($bestSellers as $product): ?>
                <?php render_product_card($product); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
