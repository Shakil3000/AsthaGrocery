<?php
/**
 * Astha Grocery - Admin Product Management (List, Search, Delete, Toggle)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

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
    }
    redirect('admin/products.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$params = [];
$whereSql = '';

if ($q !== '') {
    $whereSql = 'WHERE p.name LIKE :q OR c.name LIKE :q2';
    $pattern = '%' . $q . '%';
    $params['q'] = $pattern;
    $params['q2'] = $pattern;
}

$stmt = db()->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     $whereSql
     ORDER BY p.updated_at DESC"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products';
$activeNav = 'products';
require_once __DIR__ . '/_header.php';
?>

<div class="toolbar">
    <form action="<?= e(url('admin/products.php')) ?>" method="get" class="toolbar-search">
        <label for="admin-prod-search" class="sr-only">Search products</label>
        <input id="admin-prod-search" type="search" name="q" value="<?= e($q) ?>" placeholder="Search products or category...">
        <button type="submit" class="btn btn-outline">Search</button>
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
                    <th>Stock</th>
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
                                    <img src="<?= e(product_image($prod['image_url'])) ?>" alt="" width="40" height="40">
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
                            <td><strong class="<?= (int)$prod['stock_qty'] <= LOW_STOCK_THRESHOLD ? 'text-warn' : '' ?>"><?= (int)$prod['stock_qty'] ?></strong></td>
                            <td>
                                <?php if ((int)$prod['is_daily_deal']): ?><span class="mini-tag tag-deal">Deal</span><?php endif; ?>
                                <?php if ((int)$prod['is_best_seller']): ?><span class="mini-tag tag-best">Best</span><?php endif; ?>
                            </td>
                            <td>
                                <form action="<?= e(url('admin/products.php')) ?>" method="post" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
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
