<?php
/**
 * Astha Grocery - Admin Product Management (List, Search, Category Filter, Inline Stock, Toggle, Delete)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/components.php';

require_admin();

if (is_post()) {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        $stmt = db()->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Product deleted.');
    } elseif ($action === 'toggle_active' && $id > 0) {
        $stmt = db()->prepare('UPDATE products SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('info', 'Product visibility updated.');
    } elseif ($action === 'update_stock' && $id > 0) {
        $stockQty = max(0, (int)($_POST['stock_qty'] ?? 0));
        $stmt = db()->prepare('UPDATE products SET stock_qty = :qty WHERE id = :id');
        $stmt->execute(['qty' => $stockQty, 'id' => $id]);
        flash_set('success', 'Stock updated to ' . $stockQty . '.');
    }

    $returnQs = trim((string)($_POST['return_qs'] ?? ''));
    redirect('admin/products.php' . ($returnQs !== '' ? '?' . ltrim($returnQs, '?') : ''));
}

$categories = db()->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();

$q = trim((string)($_GET['q'] ?? ''));
$catFilter = trim((string)($_GET['category'] ?? ''));
$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE :q OR c.name LIKE :q2)';
    $pattern = '%' . $q . '%';
    $params['q'] = $pattern;
    $params['q2'] = $pattern;
}
if ($catFilter !== '') {
    $where[] = 'c.slug = :cat';
    $params['cat'] = $catFilter;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     $whereSql
     ORDER BY p.updated_at DESC"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$returnQs = http_build_query(array_filter(['q' => $q, 'category' => $catFilter]));

$pageTitle = 'Products';
$activeNav = 'products';
require_once __DIR__ . '/_header.php';
?>

<div class="toolbar">
    <form action="<?= e(url('admin/products.php')) ?>" method="get" class="toolbar-search" style="max-width:640px;flex-wrap:wrap;">
        <label for="admin-prod-search" class="sr-only">Search products</label>
        <input id="admin-prod-search" type="search" name="q" value="<?= e($q) ?>" placeholder="Search products..." style="min-width:190px;flex:1;">
        <label for="admin-prod-cat" class="sr-only">Filter by category</label>
        <select id="admin-prod-cat" name="category" class="status-select" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['slug']) ?>" <?= $catFilter === $cat['slug'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline">Filter</button>
        <?php if ($q !== '' || $catFilter !== ''): ?>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-sm btn-outline">Clear</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(url('admin/product-form.php')) ?>" class="btn btn-primary">+ Add Product</a>
</div>

<section class="card admin-panel-card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Price</th>
                    <th>Stock (Quick Edit)</th>
                    <th>Flags</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="8" class="muted">No products found.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td>
                                <div class="table-product">
                                    <img src="<?= e(theme_product_image($prod)) ?>" alt="" width="40" height="40">
                                    <strong><?= e($prod['name']) ?></strong>
                                </div>
                            </td>
                            <td><?= e($prod['category_name']) ?></td>
                            <td><?= e($prod['unit']) ?></td>
                            <td>
                                <?= e(format_bdt(effective_price($prod))) ?>
                                <?php if (discount_percent($prod) > 0): ?>
                                    <br><small class="muted" style="text-decoration:line-through;"><?= e(format_bdt((float)$prod['price'])) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form action="<?= e(url('admin/products.php')) ?>" method="post" class="inline-form" style="display:inline-flex;align-items:center;gap:0.3rem;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_stock">
                                    <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                    <input type="hidden" name="return_qs" value="<?= e($returnQs) ?>">
                                    <input type="number" name="stock_qty" min="0" value="<?= (int)$prod['stock_qty'] ?>"
                                           aria-label="Stock for <?= e($prod['name']) ?>"
                                           style="width:68px;padding:0.28rem 0.4rem;font-size:0.84rem;"
                                           class="<?= (int)$prod['stock_qty'] <= LOW_STOCK_THRESHOLD ? 'text-warn' : '' ?>">
                                    <button type="submit" class="btn btn-sm btn-outline" title="Save stock">Save</button>
                                </form>
                            </td>
                            <td>
                                <?php if ((int)$prod['is_daily_deal']): ?><span class="mini-tag tag-deal">Deal</span><?php endif; ?>
                                <?php if ((int)$prod['is_best_seller']): ?><span class="mini-tag tag-best">Best</span><?php endif; ?>
                            </td>
                            <td>
                                <form action="<?= e(url('admin/products.php')) ?>" method="post" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                    <input type="hidden" name="return_qs" value="<?= e($returnQs) ?>">
                                    <button type="submit" class="status-pill <?= (int)$prod['is_active'] ? 'status-delivered' : 'status-cancelled' ?>" style="border:0;cursor:pointer;">
                                        <?= (int)$prod['is_active'] ? 'Active' : 'Hidden' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="table-actions">
                                <a href="<?= e(url('admin/product-form.php?id=' . (int)$prod['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form action="<?= e(url('admin/products.php')) ?>" method="post" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                    <input type="hidden" name="return_qs" value="<?= e($returnQs) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger-outline" data-confirm="Delete <?= e($prod['name']) ?>?">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/_footer.php'; ?>
