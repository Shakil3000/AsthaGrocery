<?php
/**
 * Astha Grocery - Admin Category Management (CRUD)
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
        if ($name === '') {
            flash_set('error', 'Category name is required.');
        } else {
            $slug = slugify($name);
            try {
                $stmt = db()->prepare('INSERT INTO categories (name, slug, description, is_active) VALUES (:name, :slug, :desc, 1)');
                $stmt->execute(['name' => $name, 'slug' => $slug, 'desc' => $description !== '' ? $description : null]);
                flash_set('success', 'Category added.');
            } catch (PDOException $ex) {
                flash_set('error', 'A category with that name/slug already exists.');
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

$pageTitle = 'Categories';
$activeNav = 'categories';
require_once __DIR__ . '/_header.php';
?>

<div class="admin-grid-2">
    <section class="card admin-panel-card">
        <h2>All Categories</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong><?= e($cat['name']) ?></strong></td>
                            <td><code><?= e($cat['slug']) ?></code></td>
                            <td><?= (int)$cat['product_count'] ?></td>
                            <td>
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
        <h2>Add Category</h2>
        <form action="<?= e(url('admin/categories.php')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label for="cat-name">Category Name *</label>
                <input id="cat-name" type="text" name="name" placeholder="e.g. Bakery" required>
            </div>
            <div class="form-group">
                <label for="cat-desc">Short Description</label>
                <textarea id="cat-desc" name="description" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Add Category</button>
        </form>
    </section>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
