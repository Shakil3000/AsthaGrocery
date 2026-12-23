<?php
/**
 * Astha Grocery - Shared UI Card Components & Visual Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';

/** Resolve a product's displayed image URL, using bundled theme demo photos when available. */
function theme_product_image(array $product): string
{
    if (!empty($product['image_url'])) {
        return product_image((string)$product['image_url']);
    }

    $slug = (string)($product['slug'] ?? '');
    $map = [
        'rajshahi-himsagar-mango' => 'assets/images/theme/product-mango.jpg',
        'sagor-banana'            => 'assets/images/theme/product-banana.jpg',
        'green-apple'             => 'assets/images/theme/product-green-apple.jpg',
        'fresh-potato-deshi'      => 'assets/images/theme/product-potato.jpg',
        'red-onion-deshi'         => 'assets/images/theme/product-onion.jpg',
        'ripe-tomato'             => 'assets/images/theme/product-tomato.jpg',
        'fresh-liquid-milk'       => 'assets/images/theme/product-milk.jpg',
        'brown-farm-eggs'         => 'assets/images/theme/product-eggs.jpg',
        'sweet-curd-mishti-doi'   => 'assets/images/theme/product-curd.jpg',
        'miniket-rice-premium'    => 'assets/images/theme/product-rice.jpg',
        'mosur-dal-deshi'         => 'assets/images/theme/product-dal.jpg',
        'soybean-cooking-oil'     => 'assets/images/theme/product-oil.jpg',
        'turmeric-powder-pure'    => 'assets/images/theme/product-turmeric.jpg',
        'refined-white-sugar'     => 'assets/images/theme/product-sugar.jpg',
        'black-leaf-tea'          => 'assets/images/theme/product-tea.jpg',
        'butter-toast-biscuits'   => 'assets/images/theme/product-biscuits.jpg',
        'liquid-dishwash-gel'     => 'assets/images/theme/product-dishwash.jpg',
        'laundry-detergent'       => 'assets/images/theme/product-detergent.jpg',
        'broiler-chicken-dressed' => 'assets/images/theme/product-chicken.jpg',
        'fresh-rui-fish'          => 'assets/images/theme/product-rui-fish.jpg',
    ];

    if (isset($map[$slug]) && is_file(APP_ROOT . '/' . $map[$slug])) {
        return url($map[$slug]);
    }

    $catSlug = (string)($product['category_slug'] ?? '');
    $catArt = 'assets/images/theme/art-' . $catSlug . '.svg';
    if ($catSlug !== '' && is_file(APP_ROOT . '/' . $catArt)) {
        return url($catArt);
    }

    return asset('images/placeholder.svg');
}

/** Generate a consistent sample UI rating (DB reviews are out of scope). */
function sample_product_rating(array $product): array
{
    $id = max(1, (int)($product['id'] ?? 1));
    $ratings = [4.8, 4.7, 4.9, 4.6, 4.8, 4.5, 4.9, 4.7, 4.6, 4.8];
    $counts  = [320, 180, 280, 190, 95, 160, 82, 110, 220, 145];

    return [
        'score' => $ratings[$id % count($ratings)],
        'count' => $counts[$id % count($counts)],
    ];
}

/** Return unified color token metadata for a category slug. */
function category_theme(string $slug): array
{
    $themes = [
        'fresh-fruits'   => ['bg' => '#F4F9F5', 'emoji' => '🍎', 'short' => 'Fruits'],
        'vegetables'     => ['bg' => '#F4F9F5', 'emoji' => '🥦', 'short' => 'Vegetables'],
        'dairy-eggs'     => ['bg' => '#F4F9F5', 'emoji' => '🥛', 'short' => 'Dairy'],
        'rice-dal-oil'   => ['bg' => '#F4F9F5', 'emoji' => '🌾', 'short' => 'Staples'],
        'spices-pantry'  => ['bg' => '#F4F9F5', 'emoji' => '🫙', 'short' => 'Pantry'],
        'snacks-drinks'  => ['bg' => '#F4F9F5', 'emoji' => '🍵', 'short' => 'Snacks'],
        'household-care' => ['bg' => '#F4F9F5', 'emoji' => '🧴', 'short' => 'Household'],
        'meat-fish'      => ['bg' => '#F4F9F5', 'emoji' => '🐟', 'short' => 'Meat & Fish'],
    ];

    return $themes[$slug] ?? ['bg' => '#F4F9F5', 'emoji' => '🛒', 'short' => 'Grocery'];
}

/**
 * Render a unified Astha Grocery product card used on Home, Catalog, Deals & Related grids.
 *
 * @param array $product DB product row (optionally joined with category_name / category_slug)
 * @param array $opts    ['variant' => 'default'|'deal'|'compact', 'badge_mode' => 'auto'|'discount']
 */
function render_product_card(array $product, array $opts = []): void
{
    $effPrice = effective_price($product);
    $discount = discount_percent($product);
    $inStock = (int)($product['stock_qty'] ?? 0) > 0;
    $variant = (string)($opts['variant'] ?? 'default');
    $badgeMode = (string)($opts['badge_mode'] ?? 'auto');
    $imgUrl = theme_product_image($product);
    $rating = sample_product_rating($product);
    $productUrl = url('product.php?slug=' . urlencode((string)$product['slug']));
    $catSlug = (string)($product['category_slug'] ?? '');
    $isDeal = !empty($product['is_daily_deal']);
    $isBest = !empty($product['is_best_seller']);

    // Top-left status badge
    $badgeHtml = '';
    if (!$inStock) {
        $badgeHtml = '<span class="badge badge-oos">Out of stock</span>';
    } elseif ($badgeMode === 'discount' && $discount > 0) {
        $badgeHtml = '<span class="badge badge-sale">-' . $discount . '%</span>';
    } elseif ($discount > 0 && $variant === 'deal') {
        $badgeHtml = '<span class="badge badge-sale">-' . $discount . '%</span>';
    } elseif ($isBest && $variant !== 'deal') {
        $badgeHtml = '<span class="badge badge-bestseller">Best Seller</span>';
    } elseif ($isDeal) {
        $badgeHtml = '<span class="badge badge-sale">Sale</span>';
    } elseif (in_array($catSlug, ['fresh-fruits', 'vegetables'], true)) {
        $badgeHtml = '<span class="badge badge-organic">Organic</span>';
    } else {
        $badgeHtml = '<span class="badge badge-fresh">Fresh</span>';
    }

    $wishlistPayload = json_encode([
        'id'    => (int)$product['id'],
        'name'  => (string)$product['name'],
        'slug'  => (string)$product['slug'],
        'unit'  => (string)$product['unit'],
        'price' => $effPrice,
        'image' => $imgUrl,
        'url'   => $productUrl,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $cardClasses = 'product-card' . ($variant === 'deal' ? ' product-card-deal' : '') . ($variant === 'compact' ? ' product-card-compact' : '');
    ?>
    <article
        class="<?= e($cardClasses) ?>"
        data-product-card
        data-href="<?= e($productUrl) ?>"
        data-category="<?= e($catSlug) ?>"
        data-deal="<?= $isDeal ? '1' : '0' ?>"
        data-best="<?= $isBest ? '1' : '0' ?>"
    >
        <div class="product-media-wrap">
            <a href="<?= e($productUrl) ?>" class="product-thumb">
                <img src="<?= e($imgUrl) ?>" alt="<?= e((string)$product['name']) ?>" loading="lazy">
            </a>
            <?= $badgeHtml ?>
            <button
                type="button"
                class="wishlist-btn"
                data-wishlist-toggle
                data-product="<?= e((string)$wishlistPayload) ?>"
                aria-label="Save <?= e((string)$product['name']) ?> to wishlist"
                aria-pressed="false"
            >
                <?= icon('heart', 16) ?>
            </button>
        </div>

        <div class="product-body">
            <h3 class="product-title">
                <a href="<?= e($productUrl) ?>"><?= e((string)$product['name']) ?></a>
            </h3>
            <span class="product-unit"><?= e((string)$product['unit']) ?></span>

            <div class="product-rating" aria-label="Sample rating <?= e((string)$rating['score']) ?> out of 5">
                <span class="rating-star"><?= icon('star', 13) ?></span>
                <strong><?= e(number_format($rating['score'], 1)) ?></strong>
                <span class="rating-count">(<?= (int)$rating['count'] ?>)</span>
            </div>

            <div class="product-price-row">
                <span class="price-current <?= $variant === 'deal' ? 'price-deal' : '' ?>"><?= e(format_bdt($effPrice)) ?></span>
                <?php if ($discount > 0): ?>
                    <span class="price-old"><?= e(format_bdt((float)$product['price'])) ?></span>
                <?php endif; ?>
            </div>

            <form action="<?= e(url('cart.php')) ?>" method="post" class="add-to-cart-form" data-ajax-cart>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-primary btn-block btn-cart-card" <?= $inStock ? '' : 'disabled' ?>>
                    <?php if ($inStock): ?>
                        <?= icon('cart', 15) ?> <span>Add to Cart</span>
                    <?php else: ?>
                        <span>Out of Stock</span>
                    <?php endif; ?>
                </button>
            </form>
        </div>
    </article>
    <?php
}
