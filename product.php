<?php
/**
 * Astha Grocery - Editorial Product Detail Page (Reference Layout)
 * Open 2-column stage, SKU + stock line, 3×2 spec grid, joined stepper + Add to Cart,
 * Buy Now (COD), Share row, hairline Story & Additional Info rows, airy Related Products.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/components.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$id = (int)($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.slug = :slug AND p.is_active = 1
         LIMIT 1'
    );
    $stmt->execute(['slug' => $slug]);
} elseif ($id > 0) {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id = :id AND p.is_active = 1
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
} else {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$pid = (int)$product['id'];
$effPrice = effective_price($product);
$discount = discount_percent($product);
$inStock = (int)$product['stock_qty'] > 0;
$imgUrl = theme_product_image($product);
$rating = sample_product_rating($product);
$sku = 'AST-' . str_pad((string)$pid, 4, '0', STR_PAD_LEFT);
$pageTitle = (string)$product['name'];
$bodyClass = 'has-sticky-bar';

// Prev / Next active products for top-right arrows
$prevStmt = db()->prepare('SELECT name, slug FROM products WHERE is_active = 1 AND id < :id ORDER BY id DESC LIMIT 1');
$prevStmt->execute(['id' => $pid]);
$prevProd = $prevStmt->fetch() ?: null;

$nextStmt = db()->prepare('SELECT name, slug FROM products WHERE is_active = 1 AND id > :id ORDER BY id ASC LIMIT 1');
$nextStmt->execute(['id' => $pid]);
$nextProd = $nextStmt->fetch() ?: null;

// Related products (fallback to other active products if category has < 4)
$relatedStmt = db()->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.id <> :pid AND p.is_active = 1
     ORDER BY (p.category_id = :cid) DESC, p.is_best_seller DESC, p.id ASC
     LIMIT 4'
);
$relatedStmt->execute(['cid' => (int)$product['category_id'], 'pid' => $pid]);
$related = $relatedStmt->fetchAll();

$isOrganicCat = in_array((string)$product['category_slug'], ['fresh-fruits', 'vegetables'], true);
$origin = stripos((string)$product['name'], 'rajshahi') !== false ? 'Rajshahi, BD' : (stripos((string)$product['name'], 'deshi') !== false ? 'Local, BD' : 'Bangladesh');

$wishlistPayload = json_encode([
    'id'    => $pid,
    'name'  => (string)$product['name'],
    'slug'  => (string)$product['slug'],
    'unit'  => (string)$product['unit'],
    'price' => $effPrice,
    'image' => $imgUrl,
    'url'   => url('product.php?slug=' . urlencode((string)$product['slug'])),
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

require_once __DIR__ . '/includes/header.php';
?>

<div class="pdp-page">
    <!-- Breadcrumb + Prev / Next Product Bar -->
    <div class="pdp-top-strip">
        <div class="container pdp-top-strip-inner">
            <nav class="pdp-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span aria-hidden="true">/</span>
                <a href="<?= e(url('category.php?slug=' . urlencode((string)$product['category_slug']))) ?>"><?= e((string)$product['category_name']) ?></a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= e((string)$product['name']) ?></span>
            </nav>

            <div class="pdp-nav-arrows" aria-label="Browse neighboring products">
                <a href="<?= $prevProd ? e(url('product.php?slug=' . urlencode($prevProd['slug']))) : '#' ?>"
                   class="pdp-nav-arrow <?= $prevProd ? '' : 'is-disabled' ?>"
                   aria-label="<?= $prevProd ? 'Previous product: ' . e($prevProd['name']) : 'No previous product' ?>">
                    <?= icon('left', 17) ?>
                </a>
                <a href="<?= $nextProd ? e(url('product.php?slug=' . urlencode($nextProd['slug']))) : '#' ?>"
                   class="pdp-nav-arrow <?= $nextProd ? '' : 'is-disabled' ?>"
                   aria-label="<?= $nextProd ? 'Next product: ' . e($nextProd['name']) : 'No next product' ?>">
                    <?= icon('right', 17) ?>
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- 2-Column Editorial Product Stage -->
        <section class="pdp-stage">
            <div class="pdp-media">
                <?php if ($discount > 0): ?>
                    <span class="badge badge-sale">-<?= $discount ?>%</span>
                <?php elseif (!$inStock): ?>
                    <span class="badge badge-oos">Out of stock</span>
                <?php elseif (!empty($product['is_best_seller'])): ?>
                    <span class="badge badge-bestseller">Best Seller</span>
                <?php else: ?>
                    <span class="badge badge-fresh">Fresh</span>
                <?php endif; ?>

                <button
                    type="button"
                    class="wishlist-btn"
                    data-wishlist-toggle
                    data-product="<?= e((string)$wishlistPayload) ?>"
                    aria-label="Save <?= e((string)$product['name']) ?> to wishlist"
                    aria-pressed="false"
                >
                    <?= icon('heart', 18) ?>
                </button>

                <img src="<?= e($imgUrl) ?>" alt="<?= e((string)$product['name']) ?>">
            </div>

            <div class="pdp-info">
                <h1><?= e((string)$product['name']) ?></h1>

                <div class="pdp-meta-line">
                    <span>SKU: <strong><?= e($sku) ?></strong></span>
                    <span aria-hidden="true">&mdash;</span>
                    <?php if ($inStock): ?>
                        <span class="pdp-stock-ok">In Stock (<?= (int)$product['stock_qty'] ?>)</span>
                    <?php else: ?>
                        <span class="pdp-stock-out">Out of Stock</span>
                    <?php endif; ?>
                </div>

                <div class="pdp-price-line">
                    <span class="pdp-price-main"><?= e(format_bdt($effPrice)) ?></span>
                    <?php if ($discount > 0): ?>
                        <span class="pdp-price-old"><?= e(format_bdt((float)$product['price'])) ?></span>
                        <span class="pdp-save-tag">Save <?= $discount ?>%</span>
                    <?php endif; ?>
                </div>

                <!-- 3×2 Micro-Label Key Spec Grid -->
                <div class="pdp-spec-grid">
                    <div class="pdp-spec-item">
                        <small>Category</small>
                        <a href="<?= e(url('category.php?slug=' . urlencode((string)$product['category_slug']))) ?>"><?= e((string)$product['category_name']) ?></a>
                    </div>
                    <div class="pdp-spec-item">
                        <small>Pack Size</small>
                        <strong><?= e((string)$product['unit']) ?></strong>
                    </div>
                    <div class="pdp-spec-item">
                        <small>Freshness</small>
                        <strong><?= $isOrganicCat ? 'Daily Harvest' : 'Quality Checked' ?></strong>
                    </div>
                    <div class="pdp-spec-item">
                        <small>Origin</small>
                        <strong><?= e($origin) ?></strong>
                    </div>
                    <div class="pdp-spec-item">
                        <small>Delivery</small>
                        <strong>Same / Next Day</strong>
                    </div>
                    <div class="pdp-spec-item">
                        <small>Payment</small>
                        <strong>Cash on Delivery</strong>
                    </div>
                </div>

                <!-- Joined Stepper + Add to Cart + Solid Buy Now -->
                <div class="pdp-action-row">
                    <form action="<?= e(url('cart.php')) ?>" method="post" data-ajax-cart class="pdp-cart-group">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                        <div class="pdp-qty" data-qty-stepper>
                            <button type="button" data-step="-1" aria-label="Decrease quantity" <?= $inStock ? '' : 'disabled' ?>>&minus;</button>
                            <label for="detail-qty" class="sr-only">Quantity</label>
                            <input id="detail-qty" type="number" name="quantity" min="1" max="<?= max(1, (int)$product['stock_qty']) ?>" value="1" <?= $inStock ? '' : 'disabled' ?>>
                            <button type="button" data-step="1" aria-label="Increase quantity" <?= $inStock ? '' : 'disabled' ?>>+</button>
                        </div>
                        <button type="submit" class="pdp-add-btn" <?= $inStock ? '' : 'disabled' ?>>
                            <?= $inStock ? 'Add to Cart' : 'Out of Stock' ?>
                        </button>
                    </form>

                    <?php if ($inStock): ?>
                        <form action="<?= e(url('cart.php')) ?>" method="post" data-ajax-cart data-buy-now>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                            <input type="hidden" name="quantity" value="1" data-sync-qty>
                            <button type="submit" class="pdp-buy-btn">Buy Now</button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Share Row -->
                <div class="pdp-share-row">
                    <span>Share</span>
                    <button type="button" data-copy-code="link" data-share-link aria-label="Copy product link">
                        <?= icon('copy', 14) ?> <span>Copy Link</span>
                    </button>
                    <a href="<?= e(url('wishlist.php')) ?>" aria-label="View wishlist">
                        <?= icon('heart', 14) ?> <span>Wishlist</span>
                    </a>
                    <a href="<?= e(url('delivery-policy.php')) ?>" aria-label="Delivery policy">
                        <?= icon('truck', 14) ?> <span>Delivery Info</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Clean Horizontal Editorial Info Rows -->
        <section class="pdp-info-rows">
            <div class="pdp-info-row">
                <h2 class="pdp-info-label">Product Info</h2>
                <div class="pdp-info-body">
                    <p><?= nl2br(e($product['description'] ?: 'Fresh, carefully sourced grocery item packed cleanly for safe doorstep delivery across Bangladesh. Every order is inspected for quality before dispatch and supports Cash on Delivery checkout.')) ?></p>
                    <a href="<?= e(url('category.php?slug=' . urlencode((string)$product['category_slug']))) ?>" class="pdp-text-cta">
                        View more in <?= e((string)$product['category_name']) ?> &rarr;
                    </a>
                </div>
            </div>

            <div class="pdp-info-row">
                <h2 class="pdp-info-label">Additional Info</h2>
                <div class="pdp-spec-grid-4">
                    <div class="pdp-spec-item"><small>SKU Code</small><strong><?= e($sku) ?></strong></div>
                    <div class="pdp-spec-item"><small>Unit Weight</small><strong><?= e((string)$product['unit']) ?></strong></div>
                    <div class="pdp-spec-item"><small>Natural / Fresh</small><strong><?= $isOrganicCat ? 'Yes' : 'Quality Checked' ?></strong></div>
                    <div class="pdp-spec-item"><small>Return Check</small><strong>On Delivery</strong></div>
                    <div class="pdp-spec-item"><small>Available Stock</small><strong><?= (int)$product['stock_qty'] ?> units</strong></div>
                    <div class="pdp-spec-item"><small>Delivery Fee</small><strong><?= e(format_bdt(DELIVERY_FEE)) ?></strong></div>
                    <div class="pdp-spec-item"><small>Free Over</small><strong><?= e(format_bdt(FREE_DELIVERY_THRESHOLD)) ?></strong></div>
                    <div class="pdp-spec-item"><small>Sample Rating</small><strong><?= e(number_format($rating['score'], 1)) ?> / 5 (<?= (int)$rating['count'] ?>)</strong></div>
                </div>
            </div>
        </section>

        <!-- Airy Related Products Grid -->
        <?php if (!empty($related)): ?>
            <section class="pdp-related">
                <div class="pdp-related-head">
                    <h2>Related Products</h2>
                    <a href="<?= e(url('category.php?slug=' . urlencode((string)$product['category_slug']))) ?>" class="pdp-text-cta">
                        View more in this category
                    </a>
                </div>
                <div class="pdp-related-grid">
                    <?php foreach ($related as $item): ?>
                        <a href="<?= e(url('product.php?slug=' . urlencode((string)$item['slug']))) ?>" class="pdp-rel-card">
                            <div class="pdp-rel-img">
                                <img src="<?= e(theme_product_image($item)) ?>" alt="<?= e((string)$item['name']) ?>" loading="lazy">
                            </div>
                            <span class="pdp-rel-name"><?= e((string)$item['name']) ?></span>
                            <span class="pdp-rel-price"><?= e(format_bdt(effective_price($item))) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<!-- Mobile Sticky Bottom CTA Bar -->
<div class="mobile-sticky-cta" aria-label="Quick add to cart">
    <div>
        <small class="muted" style="display:block;font-size:0.74rem;"><?= e((string)$product['unit']) ?></small>
        <strong><?= e(format_bdt($effPrice)) ?></strong>
    </div>
    <form action="<?= e(url('cart.php')) ?>" method="post" data-ajax-cart>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= $pid ?>">
        <input type="hidden" name="quantity" value="1" data-sync-qty>
        <button type="submit" class="btn btn-primary" <?= $inStock ? '' : 'disabled' ?>>
            <?= icon('cart', 16) ?> <span><?= $inStock ? 'Add to Cart' : 'Out of Stock' ?></span>
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
