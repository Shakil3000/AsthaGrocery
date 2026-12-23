<?php
/**
 * Astha Grocery - Category Router & Visual Directory Page
 * With ?slug=<slug> -> 302 redirect to products.php?category=<slug>
 * Without slug     -> renders clean 8-category visual directory page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/category_art.php';

$slug = trim((string)($_GET['slug'] ?? ($_GET['c'] ?? '')));
if ($slug !== '') {
    header('Location: ' . url('products.php?category=' . urlencode($slug)), true, 302);
    exit;
}

$pageTitle = 'All Categories';
$skipDbInHeader = true;
require_once __DIR__ . '/includes/header.php';

$dirCategories = [
    ['slug' => 'fresh-fruits',   'name' => 'Fresh Fruits',    'desc' => 'Seasonal mangoes, bananas, apples & daily fresh fruit picks'],
    ['slug' => 'vegetables',     'name' => 'Vegetables',      'desc' => 'Farm-fresh potatoes, onions, tomatoes & leafy greens'],
    ['slug' => 'dairy-eggs',     'name' => 'Dairy & Eggs',    'desc' => 'Pasteurized milk, farm brown eggs & sweet curd'],
    ['slug' => 'rice-dal-oil',   'name' => 'Rice, Dal & Oil', 'desc' => 'Miniket rice, Deshi mosur dal & refined cooking oil'],
    ['slug' => 'spices-pantry',  'name' => 'Spices & Pantry', 'desc' => 'Pure turmeric, sugar, salt & cooking essentials'],
    ['slug' => 'snacks-drinks',  'name' => 'Snacks & Drinks', 'desc' => 'Sylhet black leaf tea, biscuits & everyday refreshments'],
    ['slug' => 'household-care', 'name' => 'Household Care',  'desc' => 'Dishwash gel, detergent & daily home cleaning items'],
    ['slug' => 'meat-fish',      'name' => 'Meat & Fish',     'desc' => 'Fresh broiler chicken & river fish ready to cook'],
];
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Categories</span>
        </nav>

        <div class="section-head">
            <div>
                <h1>Shop by Categories</h1>
                <p class="muted" style="margin:0.2rem 0 0;font-size:0.92rem;">Explore all 8 grocery departments with Cash on Delivery.</p>
            </div>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <a href="<?= e(url('deals.php')) ?>" class="btn btn-outline btn-sm"><?= icon('tag', 14) ?> <span>Top Offers</span></a>
                <a href="<?= e(url('best-sellers.php')) ?>" class="btn btn-primary btn-sm">Best Sellers</a>
            </div>
        </div>

        <div class="info-grid">
            <?php foreach ($dirCategories as $cat): $ct = category_theme($cat['slug']); ?>
                <a href="<?= e(url('products.php?category=' . urlencode($cat['slug']))) ?>"
                   class="card category-dir-card"
                   style="padding:1.35rem;display:flex;gap:1rem;align-items:center;background:<?= e($ct['bg']) ?>;color:var(--color-text);text-decoration:none;">
                    <span class="category-art-frame" style="flex-shrink:0;"><?= category_2d_art($cat['slug']) ?></span>
                    <div>
                        <h2 style="margin:0 0 0.2rem;font-size:1.1rem;color:var(--color-primary-dark);"><?= e($cat['name']) ?></h2>
                        <p class="muted" style="margin:0;font-size:0.86rem;"><?= e($cat['desc']) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
