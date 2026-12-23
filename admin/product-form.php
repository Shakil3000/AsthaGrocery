<?php
/**
 * Astha Grocery - Admin Product Create / Edit Form
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$categories = db()->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$product = [
    'category_id'    => $categories[0]['id'] ?? 0,
    'name'           => '',
    'description'    => '',
    'unit'           => '1 kg',
    'price'          => '',
    'discount_price' => '',
    'stock_qty'      => 10,
    'image_url'      => '',
    'is_daily_deal'  => 0,
    'is_best_seller' => 0,
    'is_active'      => 1,
];

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash_set('error', 'Product not found.');
        redirect('admin/products.php');
    }
    $product = array_merge($product, $row);
}

$errors = [];

if (is_post()) {
    require_csrf();
    $product['category_id'] = (int)($_POST['category_id'] ?? 0);
    $product['name'] = trim((string)($_POST['name'] ?? ''));
    $product['description'] = trim((string)($_POST['description'] ?? ''));
    $product['unit'] = trim((string)($_POST['unit'] ?? '1 kg'));
    $product['price'] = trim((string)($_POST['price'] ?? ''));
    $product['discount_price'] = trim((string)($_POST['discount_price'] ?? ''));
    $product['stock_qty'] = (int)($_POST['stock_qty'] ?? 0);
    $product['image_url'] = trim((string)($_POST['image_url'] ?? ''));
    $product['is_daily_deal'] = !empty($_POST['is_daily_deal']) ? 1 : 0;
    $product['is_best_seller'] = !empty($_POST['is_best_seller']) ? 1 : 0;
    $product['is_active'] = !empty($_POST['is_active']) ? 1 : 0;

    if ($product['name'] === '') {
        $errors[] = 'Product name is required.';
    }
    if ($product['category_id'] <= 0) {
        $errors[] = 'Please select a category.';
    }
    if (!is_numeric($product['price']) || (float)$product['price'] <= 0) {
        $errors[] = 'Enter a valid positive price.';
    }
    if ($product['discount_price'] !== '') {
        if (!is_numeric($product['discount_price']) || (float)$product['discount_price'] <= 0) {
            $errors[] = 'Discount price must be a positive number.';
        } elseif ((float)$product['discount_price'] >= (float)$product['price']) {
            $errors[] = 'Discount price must be lower than regular price.';
        }
    }
    if ($product['stock_qty'] < 0) {
        $errors[] = 'Stock quantity cannot be negative.';
    }

    // Validate optional manual image_url scheme
    if (empty($errors) && $product['image_url'] !== '') {
        $rawImgUrl = $product['image_url'];
        $isHttp = preg_match('#^https?://#i', $rawImgUrl) === 1;
        $isSafeRelative = preg_match('#^[a-zA-Z0-9_./-]+$#', $rawImgUrl) === 1 && strpos($rawImgUrl, '..') === false;
        if (!$isHttp && !$isSafeRelative) {
            $errors[] = 'Image URL must be an http(s) URL or a valid relative asset path.';
        }
    }

    // Track previous local image so we can clean it up if replaced
    $previousImage = $editing ? (string)($row['image_url'] ?? '') : '';

    // Optional secure image file upload
    if (empty($errors) && !empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['image_file']['tmp_name'];
        $size = (int)$_FILES['image_file']['size'];

        if ($size > MAX_UPLOAD_BYTES) {
            $errors[] = 'Uploaded image exceeds 2 MB limit.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG, and WebP images are allowed.';
            } else {
                if (!is_dir(UPLOAD_PRODUCTS_DIR)) {
                    mkdir(UPLOAD_PRODUCTS_DIR, 0755, true);
                }
                $filename = slugify($product['name']) . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                $dest = UPLOAD_PRODUCTS_DIR . '/' . $filename;
                if (move_uploaded_file($tmpPath, $dest)) {
                    $product['image_url'] = 'assets/images/products/' . $filename;
                } else {
                    $errors[] = 'Could not save uploaded image.';
                }
            }
        }
    }

    if (empty($errors)) {
        $slug = slugify($product['name']);
        // Ensure slug uniqueness
        $sCheck = db()->prepare('SELECT id FROM products WHERE slug = :slug AND id <> :id LIMIT 1');
        $sCheck->execute(['slug' => $slug, 'id' => $id]);
        if ($sCheck->fetch()) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $payload = [
            'category_id'    => $product['category_id'],
            'name'           => $product['name'],
            'slug'           => $slug,
            'description'    => $product['description'] !== '' ? $product['description'] : null,
            'unit'           => $product['unit'] !== '' ? $product['unit'] : '1 pcs',
            'price'          => round((float)$product['price'], 2),
            'discount_price' => $product['discount_price'] !== '' ? round((float)$product['discount_price'], 2) : null,
            'stock_qty'      => $product['stock_qty'],
            'image_url'      => $product['image_url'] !== '' ? $product['image_url'] : null,
            'is_daily_deal'  => $product['is_daily_deal'],
            'is_best_seller' => $product['is_best_seller'],
            'is_active'      => $product['is_active'],
        ];

        if ($editing) {
            $payload['id'] = $id;
            $stmt = db()->prepare(
                'UPDATE products
                 SET category_id = :category_id, name = :name, slug = :slug, description = :description,
                     unit = :unit, price = :price, discount_price = :discount_price, stock_qty = :stock_qty,
                     image_url = :image_url, is_daily_deal = :is_daily_deal, is_best_seller = :is_best_seller,
                     is_active = :is_active
                 WHERE id = :id'
            );
            $stmt->execute($payload);
            if (
                $previousImage !== ''
                && $previousImage !== $payload['image_url']
                && strpos($previousImage, 'assets/images/products/') === 0
            ) {
                $oldPath = APP_ROOT . '/' . $previousImage;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            flash_set('success', 'Product updated successfully.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO products
                 (category_id, name, slug, description, unit, price, discount_price, stock_qty, image_url, is_daily_deal, is_best_seller, is_active)
                 VALUES
                 (:category_id, :name, :slug, :description, :unit, :price, :discount_price, :stock_qty, :image_url, :is_daily_deal, :is_best_seller, :is_active)'
            );
            $stmt->execute($payload);
            flash_set('success', 'Product created successfully.');
        }
        redirect('admin/products.php');
    }
}

$pageTitle = $editing ? 'Edit Product' : 'Add Product';
$activeNav = 'products';
require_once __DIR__ . '/_header.php';
?>

<section class="card form-card" style="max-width:760px;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="name">Product Name *</label>
                <input id="name" type="text" name="name" value="<?= e((string)$product['name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="unit">Unit *</label>
                <input id="unit" type="text" name="unit" placeholder="1 kg, 500 g, 1 L" value="<?= e((string)$product['unit']) ?>" required>
            </div>
            <div class="form-group">
                <label for="price">Regular Price (৳) *</label>
                <input id="price" type="number" step="0.01" min="0.01" name="price" value="<?= e((string)$product['price']) ?>" required>
            </div>
            <div class="form-group">
                <label for="discount_price">Discount Price (৳)</label>
                <input id="discount_price" type="number" step="0.01" min="0.01" name="discount_price" value="<?= e((string)$product['discount_price']) ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="stock_qty">Stock Quantity *</label>
                <input id="stock_qty" type="number" min="0" name="stock_qty" value="<?= (int)$product['stock_qty'] ?>" required>
            </div>
            <div class="form-group">
                <label for="image_url">Image URL (optional)</label>
                <input id="image_url" type="text" name="image_url" placeholder="assets/images/products/..." value="<?= e((string)$product['image_url']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="image_file">Or Upload Product Image (JPG/PNG/WebP, max 2 MB)</label>
            <input id="image_file" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?= e((string)$product['description']) ?></textarea>
        </div>

        <div class="checkbox-inline-group">
            <label class="checkbox-row">
                <input type="checkbox" name="is_daily_deal" value="1" <?= !empty($product['is_daily_deal']) ? 'checked' : '' ?>>
                <span>Daily Deal</span>
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="is_best_seller" value="1" <?= !empty($product['is_best_seller']) ? 'checked' : '' ?>>
                <span>Best Seller</span>
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="is_active" value="1" <?= !empty($product['is_active']) ? 'checked' : '' ?>>
                <span>Active (Visible on Store)</span>
            </label>
        </div>

        <div class="hero-actions" style="margin-top:1.25rem;">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Create Product' ?></button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/_footer.php'; ?>
