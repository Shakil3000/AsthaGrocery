<?php
/**
 * Astha Grocery - Professional Category & Product Catalog Page
 * Features: Editorial category banner, sticky left category/price/status sidebar,
 *           horizontal category pills, active filter chips, sort toolbar & pagination.
 */

declare(strict_types=1);

$pageTitle = 'Shop Groceries';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/components.php';

$pdo = db();

$categorySlug = trim((string)($_GET['category'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$dealOnly = !empty($_GET['deal']);
$bestOnly = !empty($_GET['best_seller']);
$inStockOnly = !empty($_GET['in_stock']);
$minPrice = isset($_GET['min_price']) && is_numeric($_GET['min_price']) && (float)$_GET['min_price'] >= 0 ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) && (float)$_GET['max_price'] > 0 ? (float)$_GET['max_price'] : null;
$sort = (string)($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));

// Load all categories with active product counts
$allCategories = $pdo->query(
    'SELECT c.name, c.slug, c.description, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.id ASC'
)->fetchAll();
$totalCatalogCount = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();

$activeCategory = null;
foreach ($allCategories as $cat) {
    if ($cat['slug'] === $categorySlug) {
        $activeCategory = $cat;
        break;
    }
}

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
    $where[] = '(p.is_daily_deal = 1 OR (p.discount_price IS NOT NULL AND p.discount_price < p.price))';
}
if ($bestOnly) {
    $where[] = 'p.is_best_seller = 1';
}
if ($inStockOnly) {
    $where[] = 'p.stock_qty > 0';
}
if ($minPrice !== null) {
    $where[] = 'COALESCE(NULLIF(p.discount_price, 0), p.price) >= :min_p';
    $params['min_p'] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'COALESCE(NULLIF(p.discount_price, 0), p.price) <= :max_p';
    $params['max_p'] = $maxPrice;
}

$orderMap = [
    'newest'     => 'p.created_at DESC, p.id DESC',
    'price_asc'  => 'COALESCE(NULLIF(p.discount_price, 0), p.price) ASC',
    'price_desc' => 'COALESCE(NULLIF(p.discount_price, 0), p.price) DESC',
    'discount'   => '(CASE WHEN p.discount_price IS NOT NULL AND p.discount_price < p.price THEN (p.price - p.discount_price) / p.price ELSE 0 END) DESC',
    'name_asc'   => 'p.name ASC',
];
$orderBy = $orderMap[$sort] ?? $orderMap['newest'];
$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare(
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
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue(':' . $key, $val);
}
$stmt->bindValue(':limit', PRODUCTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

function build_catalog_url(array $overrides = [], array $remove = []): string
{
    $query = $_GET;
    foreach ($remove as $rk) {
        unset($query[$rk]);
    }
    $query = array_merge($query, $overrides);
    $query = array_filter($query, static function ($v) {
        return $v !== '' && $v !== null && $v !== '0';
    });
    return url('products.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
}

$heroTheme = $activeCategory ? category_theme($activeCategory['slug']) : ['emoji' => '🛒'];
$heroHeading = $q !== ''
    ? 'Search: "' . $q . '"'
    : ($activeCategory ? $activeCategory['name'] : ($dealOnly ? 'Daily Deals' : ($bestOnly ? 'Best Sellers' : 'All Groceries')));
$heroSub = $activeCategory && !empty($activeCategory['description'])
    ? $activeCategory['description']
    : 'Browse fresh, quality-checked groceries with transparent BDT prices and Cash on Delivery.';

$pageTitle = $heroHeading;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:1.35rem;">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?= e(url('category.php')) ?>">Categories</a>
            <span aria-hidden="true">/</span>
            <span><?= e($heroHeading) ?></span>
        </nav>

        <!-- Category Hero Banner -->
        <div class="catalog-hero">
            <div class="catalog-hero-left">
                <span class="catalog-hero-icon" aria-hidden="true"><?= $heroTheme['emoji'] ?></span>
                <div>
                    <h1><?= e($heroHeading) ?></h1>
                    <p><?= e($heroSub) ?></p>
                </div>
            </div>
            <span class="catalog-count-pill"><?= $totalItems ?> Product<?= $totalItems === 1 ? '' : 's' ?></span>
        </div>

        <div class="catalog-pro-layout">
            <!-- Left Sticky Filter & Categories Sidebar -->
            <aside class="catalog-sidebar-pro" aria-label="Category and product filters">
                <button type="button" class="catalog-filter-toggle" id="cat-filter-toggle" aria-expanded="false" aria-controls="cat-sidebar-body">
                    <span><?= icon('menu', 16) ?> Categories &amp; Filters</span>
                    <span class="caret-ico"><?= icon('chevron', 16) ?></span>
                </button>

                <div class="catalog-sidebar-body" id="cat-sidebar-body">
                    <div class="filter-section">
                        <h3>Categories</h3>
                        <ul class="cat-filter-list">
                            <li>
                                <a href="<?= e(build_catalog_url(['page' => '1'], ['category'])) ?>" class="<?= $categorySlug === '' ? 'active' : '' ?>">
                                    <span aria-hidden="true">🛒</span>
                                    <span>All Products</span>
                                    <span class="cat-filter-count"><?= $totalCatalogCount ?></span>
                                </a>
                            </li>
                            <?php foreach ($allCategories as $cat): $ct = category_theme($cat['slug']); ?>
                                <li>
                                    <a href="<?= e(build_catalog_url(['category' => $cat['slug'], 'page' => '1'])) ?>"
                                       class="<?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                                        <span aria-hidden="true"><?= $ct['emoji'] ?></span>
                                        <span><?= e($cat['name']) ?></span>
                                        <span class="cat-filter-count"><?= (int)$cat['product_count'] ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <form action="<?= e(url('products.php')) ?>" method="get">
                        <?php if ($categorySlug !== ''): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
                        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                        <?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>

                        <div class="filter-section">
                            <h3>Price Range (৳)</h3>
                            <div class="price-range-row">
                                <input type="number" name="min_price" min="0" step="1" placeholder="Min" value="<?= $minPrice !== null ? e((string)$minPrice) : '' ?>" aria-label="Minimum price">
                                <span class="muted">&ndash;</span>
                                <input type="number" name="max_price" min="1" step="1" placeholder="Max" value="<?= $maxPrice !== null ? e((string)$maxPrice) : '' ?>" aria-label="Maximum price">
                            </div>
                            <div class="price-presets">
                                <a href="<?= e(build_catalog_url(['max_price' => '100', 'page' => '1'], ['min_price'])) ?>" class="price-preset-btn">Under ৳100</a>
                                <a href="<?= e(build_catalog_url(['min_price' => '100', 'max_price' => '250', 'page' => '1'])) ?>" class="price-preset-btn">৳100&ndash;৳250</a>
                                <a href="<?= e(build_catalog_url(['min_price' => '250', 'page' => '1'], ['max_price'])) ?>" class="price-preset-btn">৳250+</a>
                            </div>
                        </div>

                        <div class="filter-section">
                            <h3>Availability &amp; Offers</h3>
                            <label class="checkbox-row"><input type="checkbox" name="in_stock" value="1" <?= $inStockOnly ? 'checked' : '' ?>> In Stock only</label>
                            <label class="checkbox-row" style="margin-top:0.35rem;"><input type="checkbox" name="deal" value="1" <?= $dealOnly ? 'checked' : '' ?>> Daily Deals / On Sale</label>
                            <label class="checkbox-row" style="margin-top:0.35rem;"><input type="checkbox" name="best_seller" value="1" <?= $bestOnly ? 'checked' : '' ?>> Best Sellers</label>
                        </div>

                        <div style="display:grid;gap:0.45rem;">
                            <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                            <a href="<?= e(url('products.php')) ?>" class="btn btn-outline btn-block btn-sm">Clear All Filters</a>
                        </div>
                    </form>
                </div>
            </aside>

            <!-- Right Column: Category Quick Pills, Sort Toolbar, Active Chips & Grid -->
            <div>
                <div class="tab-pills" style="margin-bottom:0.85rem;" aria-label="Quick category filter">
                    <a href="<?= e(build_catalog_url(['page' => '1'], ['category'])) ?>" class="tab-pill <?= $categorySlug === '' ? 'active' : '' ?>">All</a>
                    <?php foreach ($allCategories as $cat): $ct = category_theme($cat['slug']); ?>
                        <a href="<?= e(build_catalog_url(['category' => $cat['slug'], 'page' => '1'])) ?>"
                           class="tab-pill <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                            <?= $ct['emoji'] ?> <?= e($ct['short']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="catalog-toolbar">
                    <span class="muted" style="font-size:0.86rem;">
                        <?php if ($totalItems > 0): ?>
                            Showing <strong><?= $offset + 1 ?>&ndash;<?= min($totalItems, $offset + count($products)) ?></strong> of <strong><?= $totalItems ?></strong> items
                        <?php else: ?>
                            0 items matched
                        <?php endif; ?>
                    </span>

                    <form action="<?= e(url('products.php')) ?>" method="get" class="catalog-sort-wrap">
                        <?php foreach ($_GET as $gk => $gv): if ($gk === 'sort' || $gk === 'page') continue; ?>
                            <input type="hidden" name="<?= e((string)$gk) ?>" value="<?= e((string)$gv) ?>">
                        <?php endforeach; ?>
                        <label for="toolbar-sort">Sort by:</label>
                        <select id="toolbar-sort" name="sort" onchange="this.form.submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="discount" <?= $sort === 'discount' ? 'selected' : '' ?>>Biggest Discount</option>
                            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                        </select>
                    </form>
                </div>

                <?php
                $hasChips = $categorySlug !== '' || $q !== '' || $dealOnly || $bestOnly || $inStockOnly || $minPrice !== null || $maxPrice !== null;
                if ($hasChips):
                ?>
                    <div class="active-chips" aria-label="Active filters">
                        <?php if ($activeCategory): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['category'])) ?>" class="filter-chip"><?= e($activeCategory['name']) ?> &times;</a>
                        <?php endif; ?>
                        <?php if ($q !== ''): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['q'])) ?>" class="filter-chip">&ldquo;<?= e($q) ?>&rdquo; &times;</a>
                        <?php endif; ?>
                        <?php if ($minPrice !== null): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['min_price'])) ?>" class="filter-chip">Min <?= e(format_bdt($minPrice)) ?> &times;</a>
                        <?php endif; ?>
                        <?php if ($maxPrice !== null): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['max_price'])) ?>" class="filter-chip">Max <?= e(format_bdt($maxPrice)) ?> &times;</a>
                        <?php endif; ?>
                        <?php if ($inStockOnly): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['in_stock'])) ?>" class="filter-chip">In Stock &times;</a>
                        <?php endif; ?>
                        <?php if ($dealOnly): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['deal'])) ?>" class="filter-chip">Deals &times;</a>
                        <?php endif; ?>
                        <?php if ($bestOnly): ?>
                            <a href="<?= e(build_catalog_url(['page' => '1'], ['best_seller'])) ?>" class="filter-chip">Best Sellers &times;</a>
                        <?php endif; ?>
                        <a href="<?= e(url('products.php')) ?>" class="filter-chip filter-chip-clear">Clear all</a>
                    </div>
                <?php endif; ?>

                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <h3>No matching products found</h3>
                        <p>Try widening your price range, clearing filters, or browsing another category.</p>
                        <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Show All Groceries</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($products as $product): ?>
                            <?php render_product_card($product, ['badge_mode' => $dealOnly ? 'discount' : 'auto']); ?>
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

<script>
document.getElementById('cat-filter-toggle')?.addEventListener('click', function () {
    const body = document.getElementById('cat-sidebar-body');
    if (!body) return;
    const open = this.getAttribute('aria-expanded') === 'true';
    this.setAttribute('aria-expanded', String(!open));
    body.classList.toggle('open', !open);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
