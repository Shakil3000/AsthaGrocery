<?php
/**
 * Astha Grocery - JSON Products API Endpoint
 * GET /api/products.php?slug=... | ?id=... | ?category=...&q=...&deal=1&best_seller=1&min_price=&max_price=&in_stock=1&sort=&page=&per_page=
 */

declare(strict_types=1);

define('ASTHA_API_MODE', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/components.php';

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$formatProduct = static function (array $row): array {
    $eff = effective_price($row);
    $disc = discount_percent($row);
    $rating = sample_product_rating($row);
    return [
        'id'              => (int)$row['id'],
        'sku'             => 'AST-' . str_pad((string)$row['id'], 4, '0', STR_PAD_LEFT),
        'category_id'     => (int)$row['category_id'],
        'category_name'   => (string)($row['category_name'] ?? ''),
        'category_slug'   => (string)($row['category_slug'] ?? ''),
        'name'            => (string)$row['name'],
        'slug'            => (string)$row['slug'],
        'description'     => $row['description'] !== null ? (string)$row['description'] : '',
        'unit'            => (string)$row['unit'],
        'price'           => (float)$row['price'],
        'discount_price'  => $row['discount_price'] !== null ? (float)$row['discount_price'] : null,
        'effective_price' => $eff,
        'discount_pct'    => $disc,
        'formatted_price' => format_bdt($eff),
        'stock_qty'       => (int)$row['stock_qty'],
        'in_stock'        => (int)$row['stock_qty'] > 0,
        'is_daily_deal'   => (bool)$row['is_daily_deal'],
        'is_best_seller'  => (bool)$row['is_best_seller'],
        'rating'          => $rating,
        'image_url'       => theme_product_image($row),
        'url'             => url('product.php?slug=' . urlencode((string)$row['slug'])),
    ];
};

$slug = trim((string)($_GET['slug'] ?? ''));
$id = (int)($_GET['id'] ?? 0);

if ($slug !== '' || $id > 0) {
    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = 1 AND ' . ($slug !== '' ? 'p.slug = :val' : 'p.id = :val') . '
            LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute(['val' => $slug !== '' ? $slug : $id]);
    $row = $stmt->fetch();
    if (!$row) {
        json_response(['ok' => false, 'message' => 'Product not found.'], 404);
    }
    json_response(['ok' => true, 'item' => $formatProduct($row)]);
}

$where = ['p.is_active = 1'];
$params = [];

$category = trim((string)($_GET['category'] ?? ''));
if ($category !== '') {
    $where[] = 'c.slug = :category';
    $params['category'] = $category;
}

$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $where[] = '(p.name LIKE :q OR p.description LIKE :q2)';
    $params['q'] = '%' . $q . '%';
    $params['q2'] = '%' . $q . '%';
}

if (!empty($_GET['deal'])) {
    $where[] = 'p.is_daily_deal = 1';
}
if (!empty($_GET['best_seller'])) {
    $where[] = 'p.is_best_seller = 1';
}
if (!empty($_GET['in_stock'])) {
    $where[] = 'p.stock_qty > 0';
}

$minPrice = $_GET['min_price'] ?? '';
if ($minPrice !== '' && is_numeric($minPrice) && (float)$minPrice >= 0) {
    $where[] = 'COALESCE(NULLIF(p.discount_price, 0), p.price) >= :min_price';
    $params['min_price'] = (float)$minPrice;
}
$maxPrice = $_GET['max_price'] ?? '';
if ($maxPrice !== '' && is_numeric($maxPrice) && (float)$maxPrice > 0) {
    $where[] = 'COALESCE(NULLIF(p.discount_price, 0), p.price) <= :max_price';
    $params['max_price'] = (float)$maxPrice;
}

$sort = (string)($_GET['sort'] ?? 'default');
switch ($sort) {
    case 'price_asc':
        $orderBy = 'COALESCE(NULLIF(p.discount_price, 0), p.price) ASC, p.name ASC';
        break;
    case 'price_desc':
        $orderBy = 'COALESCE(NULLIF(p.discount_price, 0), p.price) DESC, p.name ASC';
        break;
    case 'name':
        $orderBy = 'p.name ASC';
        break;
    case 'discount':
        $orderBy = 'CASE WHEN p.discount_price IS NOT NULL AND p.discount_price > 0 AND p.discount_price < p.price THEN ((p.price - p.discount_price) / p.price) ELSE 0 END DESC, p.name ASC';
        break;
    default:
        $orderBy = 'p.is_best_seller DESC, p.is_daily_deal DESC, p.id DESC';
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $perPage;
$whereSql = implode(' AND ', $where);

$cStmt = db()->prepare(
    "SELECT COUNT(*) FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE {$whereSql}"
);
$cStmt->execute($params);
$total = (int)$cStmt->fetchColumn();

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE {$whereSql}
        ORDER BY {$orderBy}
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = db()->prepare($sql);
$stmt->execute($params);

$items = [];
foreach ($stmt->fetchAll() as $row) {
    $items[] = $formatProduct($row);
}

json_response([
    'ok'          => true,
    'total'       => $total,
    'page'        => $page,
    'per_page'    => $perPage,
    'total_pages' => (int)max(1, ceil($total / $perPage)),
    'items'       => $items,
]);
