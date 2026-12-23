<?php
/**
 * Astha Grocery — Home Page (11-Section Design System Implementation)
 */

declare(strict_types=1);

$pageTitle = 'Fresh Online Grocery Store';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/components.php';
require_once __DIR__ . '/includes/category_art.php';

$pdo = db();

$categories = $pdo->query(
    'SELECT c.id, c.name, c.slug, c.description, c.image_url, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.id ASC
     LIMIT 8'
)->fetchAll();

$deals = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_daily_deal = 1
     ORDER BY (CASE WHEN p.discount_price IS NOT NULL AND p.discount_price < p.price THEN (p.price - p.discount_price) / p.price ELSE 0 END) DESC, p.updated_at DESC
     LIMIT 4'
)->fetchAll();

$popularProducts = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.is_best_seller DESC, p.is_daily_deal DESC, p.id ASC
     LIMIT 20'
)->fetchAll();

$bestSellers = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_best_seller = 1
     ORDER BY p.id ASC
     LIMIT 12'
)->fetchAll();

/** Helper returning theme banner URL if file exists on disk. */
function theme_banner(string $filename): string
{
    $rel = 'assets/images/theme/' . ltrim($filename, '/');
    return is_file(APP_ROOT . '/' . $rel) ? url($rel) : '';
}

$heroImg       = theme_banner('hero-basket.jpg');
$promoFruits   = theme_banner('promo-fruits.jpg');
$promoEss      = theme_banner('promo-essentials.jpg');
$promoOrganic  = theme_banner('promo-organic.jpg');
$dealsStripImg = theme_banner('daily-deals-strip.jpg');
$deliveryImg   = theme_banner('action-delivery.jpg');
$rewardsImg    = theme_banner('action-rewards.jpg');
$storyImg      = theme_banner('brand-story.jpg');

$heroSlides = [
    [
        'image'   => $heroImg,
        'theme'   => 'green',
        'eyebrow' => 'Fresh • Healthy • Natural',
        'title'   => 'Fresh Groceries Delivered to Your Doorstep',
        'copy'    => 'Shop fresh fruits, vegetables, dairy, and pantry staples across Bangladesh with simple Cash on Delivery.',
        'cta'     => 'Shop Now',
        'href'    => url('products.php'),
    ],
    [
        'image'   => $promoFruits,
        'theme'   => 'green',
        'eyebrow' => 'Seasonal Picks',
        'title'   => 'Fresh Fruits — Up to 30% Off',
        'copy'    => 'Hand-picked sweet Rajshahi mangoes, ripe bananas, and crisp apples delivered farm fresh.',
        'cta'     => 'Shop Fruits',
        'href'    => url('products.php?category=fresh-fruits'),
    ],
    [
        'image'   => $promoEss,
        'theme'   => 'orange',
        'eyebrow' => 'Everyday Value',
        'title'   => 'Daily Kitchen Staples, Better Prices',
        'copy'    => 'Stock up on Miniket rice, Deshi mosur dal, cooking oil, sugar, and pure spices for the whole family.',
        'cta'     => 'Shop Staples',
        'href'    => url('products.php?category=rice-dal-oil'),
    ],
    [
        'image'   => $promoOrganic,
        'theme'   => 'teal',
        'eyebrow' => 'Farm to Table',
        'title'   => 'Organic Produce — Pure & Natural',
        'copy'    => 'Crisp green vegetables and clean everyday essentials carefully packed for lasting freshness.',
        'cta'     => 'Shop Organic',
        'href'    => url('products.php?category=vegetables'),
    ],
    [
        'image'   => $dealsStripImg,
        'theme'   => 'green',
        'eyebrow' => 'Limited Time',
        'title'   => 'Daily Fresh Deals — Up to 50% Off',
        'copy'    => 'Grab today&rsquo;s biggest grocery savings before the midnight countdown ends.',
        'cta'     => 'View Deals',
        'href'    => url('deals.php'),
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- 1. Reference Layer: Floating Left Category Sidebar + Seamless Dark Sub-Nav & 5-Slide Hero -->
<section class="hero-stage">
    <div class="container">
        <div class="hero-layout">
            <!-- Floating Left Category Sidebar (overlaps top dark band & hero edge) -->
            <aside class="hero-sidebar" aria-label="Shop by categories">
                <button
                    type="button"
                    class="hero-sidebar-toggle"
                    id="hero-sidebar-toggle"
                    aria-expanded="false"
                    aria-controls="hero-sidebar-panel"
                >
                    <span class="hero-sidebar-toggle-left">
                        <?= icon('menu', 17) ?>
                        <span>Shop by Categories</span>
                    </span>
                    <span class="hero-sidebar-caret"><?= icon('chevron', 16) ?></span>
                </button>
                <div class="hero-sidebar-panel" id="hero-sidebar-panel">
                    <ul class="sidebar-cat-list">
                        <?php foreach ($categories as $cat): $ct = category_theme($cat['slug']); ?>
                            <li>
                                <a href="<?= e(url('category.php?slug=' . urlencode($cat['slug']))) ?>">
                                    <span class="sidebar-cat-emoji" aria-hidden="true"><?= $ct['emoji'] ?></span>
                                    <span><?= e($cat['name']) ?></span>
                                    <span class="sidebar-cat-arrow"><?= icon('right', 14) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <hr class="sidebar-divider">
                    <ul class="sidebar-cat-list sidebar-quick-links">
                        <li>
                            <a href="<?= e(url('deals.php')) ?>">
                                <span class="sidebar-quick-icon"><?= icon('tag', 14) ?></span>
                                <span>Top Offers</span>
                                <span class="sidebar-cat-arrow"><?= icon('right', 14) ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= e(url('best-sellers.php')) ?>">
                                <span class="sidebar-quick-icon"><?= icon('flame', 14) ?></span>
                                <span>Best Sellers</span>
                                <span class="sidebar-cat-arrow"><?= icon('right', 14) ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </aside>

            <!-- Right Column: Flush Dark Sub-Header Menu + Zero-Gap 5-Slide Hero Slider -->
            <div class="hero-main-col">
                <div class="hero-subnav" aria-label="Featured navigation">
                    <nav class="subnav-links" aria-label="Primary navigation">
                        <a href="<?= e(url('index.php')) ?>" class="active">Home</a>
                        <a href="<?= e(url('products.php')) ?>">Shop</a>
                        <a href="<?= e(url('deals.php')) ?>">Deals</a>
                        <a href="<?= e(url('best-sellers.php')) ?>">Best Sellers</a>
                        <a href="<?= e(url('about.php')) ?>">About Us</a>
                        <a href="<?= e(url('contact.php')) ?>">Contact</a>
                        <a href="<?= e(url('policy.php')) ?>">Policies</a>
                    </nav>
                    <div class="subnav-right">
                        <button type="button" class="subnav-deliver" data-open-modal="location-modal" aria-label="Change delivery location">
                            <?= icon('pin', 14) ?>
                            <span id="selected-location-hero">Dhaka</span>
                        </button>
                        <a href="<?= e(url('contact.php')) ?>" class="subnav-support">
                            <?= icon('headset', 16) ?>
                            <span>Support: +880 1700-000000</span>
                        </a>
                    </div>
                </div>

                <div
                    class="hero-slider"
                    data-hero-slider
                    role="region"
                    aria-roledescription="carousel"
                    aria-label="Featured grocery offers"
                    tabindex="0"
                >
                    <div class="hero-slides">
                        <?php foreach ($heroSlides as $i => $slide): $isFirst = ($i === 0); ?>
                            <article
                                class="hero-slide hero-slide-theme-<?= e($slide['theme']) ?> <?= $isFirst ? 'active' : '' ?>"
                                data-hero-slide
                                role="group"
                                aria-roledescription="slide"
                                aria-label="Slide <?= $i + 1 ?> of <?= count($heroSlides) ?>"
                                aria-hidden="<?= $isFirst ? 'false' : 'true' ?>"
                            >
                                <?php if ($slide['image'] !== ''): ?>
                                    <img
                                        src="<?= e($slide['image']) ?>"
                                        alt=""
                                        class="hero-slide-img"
                                        <?= $isFirst ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                                    >
                                <?php endif; ?>
                                <div class="hero-slide-scrim" aria-hidden="true"></div>
                                <div class="hero-slide-content">
                                    <span class="hero-slide-eyebrow"><?= e($slide['eyebrow']) ?></span>
                                    <?php if ($isFirst): ?>
                                        <h1><?= e($slide['title']) ?></h1>
                                    <?php else: ?>
                                        <h2><?= e($slide['title']) ?></h2>
                                    <?php endif; ?>
                                    <p><?= $slide['copy'] ?></p>
                                    <a href="<?= e($slide['href']) ?>" class="btn btn-cream btn-lg" tabindex="<?= $isFirst ? '0' : '-1' ?>">
                                        <span><?= e($slide['cta']) ?></span> <?= icon('arrow', 17) ?>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="hero-arrow hero-arrow-prev" data-hero-prev aria-label="Previous slide">
                        <?= icon('left', 20) ?>
                    </button>
                    <button type="button" class="hero-arrow hero-arrow-next" data-hero-next aria-label="Next slide">
                        <?= icon('right', 20) ?>
                    </button>

                    <div class="hero-dots" role="group" aria-label="Choose hero slide">
                        <?php foreach ($heroSlides as $i => $slide): ?>
                            <button
                                type="button"
                                class="hero-dot"
                                data-hero-dot="<?= $i ?>"
                                aria-label="Go to slide <?= $i + 1 ?>: <?= e($slide['title']) ?>"
                                aria-current="<?= $i === 0 ? 'true' : 'false' ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Compact Trust Strip neatly aligned below Hero Stage -->
<section class="trust-band" aria-label="Store guarantees">
    <div class="container">
        <div class="trust-strip trust-strip-shell">
            <div class="trust-item">
                <span class="trust-icon-2d"><?= trust_svg_icon('fresh') ?></span>
                <span class="trust-item-copy"><strong>100% Fresh Products</strong><small>Farm-picked daily</small></span>
            </div>
            <div class="trust-item">
                <span class="trust-icon-2d"><?= trust_svg_icon('delivery') ?></span>
                <span class="trust-item-copy"><strong>Fast &amp; Reliable Delivery</strong><small>Same / next day Dhaka</small></span>
            </div>
            <div class="trust-item">
                <span class="trust-icon-2d"><?= trust_svg_icon('cod') ?></span>
                <span class="trust-item-copy"><strong>Secure COD Checkout</strong><small>Pay cash on delivery</small></span>
            </div>
            <div class="trust-item">
                <span class="trust-icon-2d"><?= trust_svg_icon('returns') ?></span>
                <span class="trust-item-copy"><strong>Easy Returns</strong><small>Check fresh on arrival</small></span>
            </div>
        </div>
    </div>
</section>

<!-- 2. Shop by Category (8 Professional 2D Vector Pastel Cards) -->
<section class="section">
    <div class="container">
        <div class="section-head-rich">
            <div>
                <h2>Shop by Category</h2>
                <p>Explore 8 farm-fresh grocery departments delivered across Bangladesh</p>
            </div>
            <a href="<?= e(url('category.php')) ?>" class="btn-section-pill">View All Categories <?= icon('arrow', 15) ?></a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $cat): $ct = category_theme($cat['slug']); $cnt = (int)($cat['product_count'] ?? 0); ?>
                <a href="<?= e(url('category.php?slug=' . urlencode($cat['slug']))) ?>"
                   class="category-tile-pro"
                   style="background: <?= e($ct['bg']) ?>;">
                    <span class="category-art-frame"><?= category_2d_art($cat['slug']) ?></span>
                    <span class="category-label"><?= e($cat['name']) ?></span>
                    <span class="category-count-pill"><?= $cnt ?> item<?= $cnt === 1 ? '' : 's' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. 3-Column Promo Banner Grid -->
<section class="section-tight">
    <div class="container">
        <div class="promo-grid-3">
            <article class="promo-card promo-fruits">
                <?php if ($promoFruits !== ''): ?>
                    <img src="<?= e($promoFruits) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <div class="promo-copy">
                    <h3>Fresh Fruits<br>Up to 30% Off</h3>
                    <a href="<?= e(url('products.php?category=fresh-fruits')) ?>" class="btn btn-white btn-sm btn-pill">
                        <span>Shop Now</span> <?= icon('arrow', 14) ?>
                    </a>
                </div>
            </article>

            <article class="promo-card promo-essentials">
                <?php if ($promoEss !== ''): ?>
                    <img src="<?= e($promoEss) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <div class="promo-copy">
                    <h3>Daily Essentials<br>Better Prices Every Day</h3>
                    <a href="<?= e(url('products.php?category=rice-dal-oil')) ?>" class="btn btn-white btn-sm btn-pill">
                        <span>Shop Now</span> <?= icon('arrow', 14) ?>
                    </a>
                </div>
            </article>

            <article class="promo-card promo-organic">
                <?php if ($promoOrganic !== ''): ?>
                    <img src="<?= e($promoOrganic) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <div class="promo-copy">
                    <h3>Organic Products<br>Pure &amp; Natural</h3>
                    <a href="<?= e(url('products.php?category=vegetables')) ?>" class="btn btn-white btn-sm btn-pill">
                        <span>Shop Now</span> <?= icon('arrow', 14) ?>
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- 4. Deals of the Day (4-Col + BST Midnight Countdown) -->
<?php if (!empty($deals)): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div class="section-head-left">
                <h2>Deals of the Day</h2>
                <div class="countdown-group" data-countdown-midnight aria-label="Time left for today's deals">
                    <span class="countdown-chip"><strong data-cd="hrs">12</strong><small>Hrs</small></span>
                    <span class="countdown-chip"><strong data-cd="mins">00</strong><small>Mins</small></span>
                    <span class="countdown-chip"><strong data-cd="secs">00</strong><small>Secs</small></span>
                </div>
            </div>
            <a href="<?= e(url('deals.php')) ?>" class="section-link">View All Deals <?= icon('arrow', 15) ?></a>
        </div>
        <div class="product-grid product-grid-deals">
            <?php foreach ($deals as $deal): ?>
                <?php render_product_card($deal, ['variant' => 'deal', 'badge_mode' => 'discount']); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 5. Popular Products (Tabbed 5-Col Desktop Grid) -->
<?php if (!empty($popularProducts)): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Popular Products</h2>
            <div class="tab-pills" data-tab-filter="popular-grid" role="group" aria-label="Filter popular products">
                <button type="button" class="tab-pill active" data-filter-value="all">All</button>
                <?php foreach (array_slice($categories, 0, 6) as $cat): $ct = category_theme($cat['slug']); ?>
                    <button type="button" class="tab-pill" data-filter-value="<?= e($cat['slug']) ?>"><?= e($ct['short']) ?></button>
                <?php endforeach; ?>
                <a href="<?= e(url('products.php')) ?>" class="tab-pill">More &rarr;</a>
            </div>
        </div>
        <div class="product-grid product-grid-popular" id="popular-grid">
            <?php foreach ($popularProducts as $product): ?>
                <?php render_product_card($product); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 6. Full-Width Daily Fresh Deals Strip -->
<section class="section-tight">
    <div class="container">
        <div class="deals-strip">
            <?php if ($dealsStripImg !== ''): ?>
                <img src="<?= e($dealsStripImg) ?>" alt="" loading="lazy">
            <?php endif; ?>
            <div class="deals-strip-copy">
                <h2>Daily Fresh Deals</h2>
                <p>Save more on your favorite fruits, vegetables, dairy, and pantry staples every day.</p>
                <a href="<?= e(url('products.php?deal=1')) ?>" class="btn btn-white btn-pill">
                    <span>View Deals</span> <?= icon('arrow', 15) ?>
                </a>
            </div>
            <div class="discount-burst" aria-label="Up to 50% off">
                <div><span>Up to</span><strong>50%</strong><span>OFF</span></div>
            </div>
        </div>
    </div>
</section>

<!-- 7. 2-Column Action Promo Cards (WELCOME Free Delivery + Rewards) -->
<section class="section">
    <div class="container">
        <div class="action-grid-2">
            <article class="action-card action-delivery">
                <?php if ($deliveryImg !== ''): ?>
                    <img src="<?= e($deliveryImg) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <div class="action-copy">
                    <h3>Free Delivery<br>On Your First Order</h3>
                    <p>Preview code:
                        <button type="button" class="promo-code-chip" data-copy-code="WELCOME" title="Click to copy promo code">
                            WELCOME <?= icon('copy', 13) ?>
                        </button>
                    </p>
                    <a href="<?= e(url('products.php')) ?>" class="btn btn-white btn-pill btn-sm">
                        <span>Shop Now</span> <?= icon('arrow', 14) ?>
                    </a>
                </div>
            </article>

            <article class="action-card action-rewards">
                <?php if ($rewardsImg !== ''): ?>
                    <img src="<?= e($rewardsImg) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <div class="action-copy">
                    <h3>Join Astha<br>Rewards Program</h3>
                    <p>Earn points &amp; unlock exclusive member grocery offers soon.</p>
                    <button type="button" class="btn btn-white btn-pill btn-sm" data-open-modal="rewards-modal">
                        <span>Learn More</span> <?= icon('arrow', 14) ?>
                    </button>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- 8. Shop by Needs -->
<section class="section-tight">
    <div class="container">
        <div class="section-head">
            <h2>Shop by Needs</h2>
        </div>
        <div class="needs-grid">
            <a href="<?= e(url('products.php?category=snacks-drinks')) ?>" class="need-card">
                <span class="need-icon" style="background:#FFF3E8;" aria-hidden="true">🍜</span>
                <strong>Quick Meals</strong>
                <span>Ready in Minutes</span>
            </a>
            <a href="<?= e(url('products.php?category=fresh-fruits')) ?>" class="need-card">
                <span class="need-icon" style="background:#ECF7EE;" aria-hidden="true">🥗</span>
                <strong>Healthy Living</strong>
                <span>Eat Better Every Day</span>
            </a>
            <a href="<?= e(url('products.php?deal=1')) ?>" class="need-card">
                <span class="need-icon" style="background:#FDF0F2;" aria-hidden="true">💰</span>
                <strong>Budget Friendly</strong>
                <span>Save More on Deals</span>
            </a>
            <a href="<?= e(url('products.php?category=rice-dal-oil')) ?>" class="need-card">
                <span class="need-icon" style="background:#EEF6FC;" aria-hidden="true">🧺</span>
                <strong>Family Packs</strong>
                <span>Staples for Everyone</span>
            </a>
        </div>
    </div>
</section>

<!-- 9. Best Selling Products (Tabbed 4-Col Carousel) -->
<?php if (!empty($bestSellers)): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Best Selling Products</h2>
            <div class="tab-pills" data-tab-filter="best-carousel" role="group" aria-label="Filter best selling products">
                <button type="button" class="tab-pill active" data-filter-value="all">All</button>
                <button type="button" class="tab-pill" data-filter-value="fresh-fruits">Fruits</button>
                <button type="button" class="tab-pill" data-filter-value="vegetables">Vegetables</button>
                <button type="button" class="tab-pill" data-filter-value="dairy-eggs">Dairy</button>
                <button type="button" class="tab-pill" data-filter-value="rice-dal-oil">Staples</button>
            </div>
        </div>
        <div class="carousel-wrap">
            <button type="button" class="carousel-btn carousel-prev" data-carousel-dir="-1" data-carousel-target="best-carousel" aria-label="Scroll left">
                <?= icon('left', 18) ?>
            </button>
            <div class="carousel-track" id="best-carousel">
                <?php foreach ($bestSellers as $bs): ?>
                    <?php render_product_card($bs, ['variant' => 'compact']); ?>
                <?php endforeach; ?>
            </div>
            <button type="button" class="carousel-btn carousel-next" data-carousel-dir="1" data-carousel-target="best-carousel" aria-label="Scroll right">
                <?= icon('right', 18) ?>
            </button>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 10. Brand Story Banner -->
<section class="section">
    <div class="container">
        <div class="story-banner">
            <?php if ($storyImg !== ''): ?>
                <img src="<?= e($storyImg) ?>" alt="" loading="lazy">
            <?php endif; ?>
            <div class="story-copy">
                <h2>Good Food<br>Brings People Together</h2>
                <p>At Astha Grocery, we&rsquo;re committed to providing you with the freshest local produce, honest prices, and a healthier tomorrow for every Bangladeshi home.</p>
                <a href="<?= e(url('about.php')) ?>" class="btn btn-primary btn-lg">
                    <span>Shop Now</span> <?= icon('arrow', 16) ?>
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
