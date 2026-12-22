<?php
/**
 * Astha Grocery - Product Catalog with Category Filter, Search, Sort & Pagination
 */

declare(strict_types=1);

$pageTitle = 'Products';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
db();
require_once __DIR__ . '/includes/header.php';

$categorySlug = trim((string)($_GET['category'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$dealOnly = !empty($_GET['deal']);
$bestOnly = !empty($_GET['best_seller']);
$sort = (string)($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['p.is_active = 1'];
$params = [];

if ($categorySlug !== '') {
    $where[] = 'c.slug = :cat_slug';
    $params['cat_slug'] = $categorySlug;
}
if ($q !== '') {
    $where[] = '(p.name LIKE :q1 OR p.description LIKE :q2 OR c.name LIKE :q3)';
    $pattern = '%' . $q . '%';
    $params['q1'] = $pattern;
    $params['q2'] = $pattern;
    $params['q3'] = $pattern;
}
if ($dealOnly) {
    $where[] = 'p.is_daily_deal = 1';
}
if ($bestOnly) {
    $where[] = 'p.is_best_seller = 1';
}

$orderMap = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'COALESCE(NULLIF(p.discount_price, 0), p.price) ASC',
    'price_desc' => 'COALESCE(NULLIF(p.discount_price, 0), p.price) DESC',
    'name_asc'   => 'p.name ASC',
];
$orderBy = $orderMap[$sort] ?? $orderMap['newest'];
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare(
    "SELECT COUNT(*) FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE $whereSql"
);
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / PRODUCTS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * PRODUCTS_PER_PAGE;

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset";
$stmt = db()->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue(':' . $key, $val);
}
$stmt->bindValue(':limit', PRODUCTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$allCategories = db()->query('SELECT name, slug FROM categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

function build_catalog_url(array $overrides = []): string
{
    $query = array_merge($_GET, $overrides);
    $query = array_filter($query, static function ($v) {
        return $v !== '' && $v !== null && $v !== '0';
    });
    return url('products.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
}
?>

<section class="section">
    <div class="container">
        <div class="catalog-layout">
            <aside class="catalog-sidebar" aria-label="Product filters">
                <h2>Filters</h2>
                <form action="<?= e(url('products.php')) ?>" method="get" class="filter-form">
                    <?php if ($q !== ''): ?>
                        <input type="hidden" name="q" value="<?= e($q) ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="filter-category">Category</label>
                        <select id="filter-category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($allCategories as $cat): ?>
                                <option value="<?= e($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="filter-sort">Sort by</label>
                        <select id="filter-sort" name="sort">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                        </select>
                    </div>

                    <label class="checkbox-row">
                        <input type="checkbox" name="deal" value="1" <?= $dealOnly ? 'checked' : '' ?>>
                        <span>Daily Deals only</span>
                    </label>
                    <label class="checkbox-row">
                        <input type="checkbox" name="best_seller" value="1" <?= $bestOnly ? 'checked' : '' ?>>
                        <span>Best Sellers only</span>
                    </label>

                    <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                    <a href="<?= e(url('products.php')) ?>" class="btn btn-outline btn-block">Reset</a>
                </form>
            </aside>

            <div>
                <div class="section-head">
                    <div>
                        <h1>
                            <?php if ($q !== ''): ?>
                                Search: &ldquo;<?= e($q) ?>&rdquo;
                            <?php elseif ($dealOnly): ?>
                                Daily Deals
                            <?php elseif ($bestOnly): ?>
                                Best Sellers
                            <?php else: ?>
                                All Products
                            <?php endif; ?>
                        </h1>
                        <p class="muted"><?= $totalItems ?> item<?= $totalItems === 1 ? '' : 's' ?> found</p>
                    </div>
                </div>

                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <h3>No matching products found</h3>
                        <p>Try a different keyword or clear your filters to browse our grocery catalog.</p>
                        <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Browse All Products</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($products as $product): ?>
                            <?php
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
                                    <span class="product-meta"><?= e($product['category_name']) ?> &middot; <?= e($product['unit']) ?></span>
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
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav class="pagination" aria-label="Pagination">
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <a href="<?= e(build_catalog_url(['page' => (string)$p])) ?>"
                                   class="page-link <?= $p === $page ? 'active' : '' ?>"
                                   <?= $p === $page ? 'aria-current="page"' : '' ?>>
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
