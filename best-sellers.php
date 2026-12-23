<?php
/**
 * Astha Grocery - Dedicated Best Sellers Page
 */

declare(strict_types=1);

$pageTitle = 'Best Sellers';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/components.php';

$bestSellers = db()->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_best_seller = 1
     ORDER BY p.id ASC'
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Best Sellers</span>
        </nav>

        <div class="section-head">
            <div>
                <h1>Best Selling Groceries</h1>
                <p class="muted" style="margin:0.2rem 0 0;font-size:0.9rem;">Most loved fruits, vegetables, dairy, and kitchen staples ordered daily by our shoppers.</p>
            </div>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <a href="<?= e(url('deals.php')) ?>" class="btn btn-outline btn-sm"><?= icon('tag', 14) ?> <span>Daily Deals</span></a>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary btn-sm">All Products</a>
            </div>
        </div>

        <?php if (empty($bestSellers)): ?>
            <div class="empty-state">
                <h3>No best sellers featured yet</h3>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Browse Catalog</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($bestSellers as $product): ?>
                    <?php render_product_card($product); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
