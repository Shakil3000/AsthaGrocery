<?php
/**
 * Astha Grocery - Single Product Detail Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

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

$effPrice = effective_price($product);
$discount = discount_percent($product);
$inStock = (int)$product['stock_qty'] > 0;
$pageTitle = $product['name'];

require_once __DIR__ . '/includes/header.php';

$relatedStmt = db()->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = :cid AND p.id <> :pid AND p.is_active = 1
     LIMIT 4'
);
$relatedStmt->execute(['cid' => (int)$product['category_id'], 'pid' => (int)$product['id']]);
$related = $relatedStmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a> /
            <a href="<?= e(url('products.php?category=' . urlencode($product['category_slug']))) ?>"><?= e($product['category_name']) ?></a> /
            <span><?= e($product['name']) ?></span>
        </nav>

        <div class="product-detail">
            <div class="product-detail-media">
                <img src="<?= e(product_image($product['image_url'])) ?>" alt="<?= e($product['name']) ?>">
            </div>

            <div class="product-detail-info">
                <span class="product-meta"><?= e($product['category_name']) ?> &middot; <?= e($product['unit']) ?></span>
                <h1><?= e($product['name']) ?></h1>

                <div class="product-price-row product-price-lg">
                    <span class="price-current"><?= e(format_bdt($effPrice)) ?></span>
                    <?php if ($discount > 0): ?>
                        <span class="price-old"><?= e(format_bdt((float)$product['price'])) ?></span>
                        <span class="badge badge-deal">Save <?= $discount ?>%</span>
                    <?php endif; ?>
                </div>

                <p class="stock-status <?= $inStock ? 'in-stock' : 'out-of-stock' ?>">
                    <?php if ($inStock): ?>
                        In stock (<?= (int)$product['stock_qty'] ?> available)
                    <?php else: ?>
                        Currently out of stock
                    <?php endif; ?>
                </p>

                <p class="product-description"><?= nl2br(e($product['description'] ?: 'Fresh quality grocery item available for Cash on Delivery.')) ?></p>

                <form action="<?= e(url('cart.php')) ?>" method="post" class="detail-cart-form" data-ajax-cart>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

                    <div class="qty-row">
                        <label for="detail-qty">Quantity</label>
                        <input
                            id="detail-qty"
                            type="number"
                            name="quantity"
                            min="1"
                            max="<?= max(1, (int)$product['stock_qty']) ?>"
                            value="1"
                            <?= $inStock ? '' : 'disabled' ?>
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg" <?= $inStock ? '' : 'disabled' ?>>
                        <?= $inStock ? 'Add to Cart' : 'Out of Stock' ?>
                    </button>
                </form>

                <ul class="detail-perks">
                    <li>Cash on Delivery available</li>
                    <li>Free delivery on orders over <?= e(format_bdt(FREE_DELIVERY_THRESHOLD)) ?></li>
                </ul>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <div class="section-spacer">
                <div class="section-head">
                    <h2>Related Products</h2>
                </div>
                <div class="product-grid">
                    <?php foreach ($related as $item): ?>
                        <article class="product-card">
                            <a href="<?= e(url('product.php?slug=' . urlencode($item['slug']))) ?>" class="product-thumb">
                                <img src="<?= e(product_image($item['image_url'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                            </a>
                            <div class="product-body">
                                <span class="product-meta"><?= e($item['unit']) ?></span>
                                <h3 class="product-title">
                                    <a href="<?= e(url('product.php?slug=' . urlencode($item['slug']))) ?>"><?= e($item['name']) ?></a>
                                </h3>
                                <div class="product-price-row">
                                    <span class="price-current"><?= e(format_bdt(effective_price($item))) ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
