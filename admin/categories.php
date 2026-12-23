<?php
/**
 * Astha Grocery - Admin Category Management (Create, Edit, Delete)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

if (is_post()) {
    require_csrf();
    $action = (string)($_POST['action'] ?? 'create');

    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '') {
            flash_set('error', 'Category name is required.');
        } else {
            $slug = slugify($name);
            try {
                $stmt = db()->prepare('INSERT INTO categories (name, slug, description, is_active) VALUES (:name, :slug, :desc, :active)');
                $stmt->execute([
                    'name'   => $name,
                    'slug'   => $slug,
                    'desc'   => $description !== '' ? $description : null,
                    'active' => $isActive,
                ]);
                flash_set('success', 'Category added.');
            } catch (PDOException $ex) {
                error_log('Category create failed: ' . $ex->getMessage());
                flash_set('error', 'A category with that name/slug already exists.');
            }
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $slugInput = trim((string)($_POST['slug'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || $name === '') {
            flash_set('error', 'Valid category ID and name are required.');
        } else {
            $slug = slugify($slugInput !== '' ? $slugInput : $name);
            try {
                $check = db()->prepare('SELECT id FROM categories WHERE slug = :slug AND id <> :id LIMIT 1');
                $check->execute(['slug' => $slug, 'id' => $id]);
                if ($check->fetch()) {
                    $slug .= '-' . $id;
                }
                $stmt = db()->prepare(
                    'UPDATE categories SET name = :name, slug = :slug, description = :desc, is_active = :active WHERE id = :id'
                );
                $stmt->execute([
                    'name'   => $name,
                    'slug'   => $slug,
                    'desc'   => $description !== '' ? $description : null,
                    'active' => $isActive,
                    'id'     => $id,
                ]);
                flash_set('success', 'Category updated successfully.');
            } catch (PDOException $ex) {
                flash_set('error', 'Could not update category. Check slug uniqueness.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->execute(['id' => $id]);
            flash_set('success', 'Category deleted.');
        } catch (PDOException $ex) {
            flash_set('error', 'Cannot delete category while products still belong to it.');
        }
    }
    redirect('admin/categories.php');
}

$categories = db()->query(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.name ASC'
)->fetchAll();

$editId = (int)($_GET['edit'] ?? 0);
$editingCategory = null;
if ($editId > 0) {
    foreach ($categories as $cat) {
        if ((int)$cat['id'] === $editId) {
            $editingCategory = $cat;
            break;
        }
    }
}

$pageTitle = 'Categories';
$activeNav = 'categories';
require_once __DIR__ . '/_header.php';
?>

<div class="admin-grid-2">
    <section class="card admin-panel-card">
        <div class="panel-head">
            <h2>All Categories (<?= count($categories) ?>)</h2>
            <?php if ($editingCategory): ?>
                <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-sm btn-outline">+ New Category</a>
            <?php endif; ?>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>
                                <strong><?= e($cat['name']) ?></strong>
                                <?php if (!empty($cat['description'])): ?>
                                    <br><small class="muted"><?= e((string)$cat['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><code><?= e($cat['slug']) ?></code></td>
                            <td>
                                <a href="<?= e(url('admin/products.php?category=' . urlencode((string)$cat['slug']))) ?>">
                                    <?= (int)$cat['product_count'] ?>
                                </a>
                            </td>
                            <td>
                                <span class="status-pill <?= (int)$cat['is_active'] ? 'status-delivered' : 'status-cancelled' ?>">
                                    <?= (int)$cat['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td class="table-actions">
                                <a href="<?= e(url('admin/categories.php?edit=' . (int)$cat['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form action="<?= e(url('admin/categories.php')) ?>" method="post" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger-outline" data-confirm="Delete category <?= e($cat['name']) ?>?">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card form-card">
        <h2><?= $editingCategory ? 'Edit Category' : 'Add Category' ?></h2>
        <form action="<?= e(url('admin/categories.php')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editingCategory ? 'update' : 'create' ?>">
            <?php if ($editingCategory): ?>
                <input type="hidden" name="id" value="<?= (int)$editingCategory['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="cat-name">Category Name *</label>
                <input id="cat-name" type="text" name="name" placeholder="e.g. Bakery" value="<?= e((string)($editingCategory['name'] ?? '')) ?>" required>
            </div>

            <?php if ($editingCategory): ?>
                <div class="form-group">
                    <label for="cat-slug">URL Slug</label>
                    <input id="cat-slug" type="text" name="slug" value="<?= e((string)$editingCategory['slug']) ?>" placeholder="auto-generated-from-name">
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="cat-desc">Short Description</label>
                <textarea id="cat-desc" name="description" rows="3"><?= e((string)($editingCategory['description'] ?? '')) ?></textarea>
            </div>

            <label class="checkbox-row" style="margin-bottom:1rem;">
                <input type="checkbox" name="is_active" value="1" <?= (!$editingCategory || !empty($editingCategory['is_active'])) ? 'checked' : '' ?>>
                <span>Active (Visible on Storefront)</span>
            </label>

            <div class="hero-actions">
                <button type="submit" class="btn btn-primary btn-block"><?= $editingCategory ? 'Save Changes' : 'Add Category' ?></button>
                <?php if ($editingCategory): ?>
                    <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-outline">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
