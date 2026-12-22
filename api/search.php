<?php
/**
 * Astha Grocery - JSON Live Search Endpoint
 * GET /api/search.php?q=<term>
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$q = trim((string)($_GET['q'] ?? ''));

if (mb_strlen($q) < 2) {
    echo json_encode(['ok' => true, 'items' => []]);
    exit;
}

$stmt = db()->prepare(
    'SELECT id, name, slug, unit, price, discount_price, image_url
     FROM products
     WHERE is_active = 1 AND (name LIKE :q OR description LIKE :q2)
     ORDER BY is_best_seller DESC, name ASC
     LIMIT 8'
);
$pattern = '%' . $q . '%';
$stmt->execute(['q' => $pattern, 'q2' => $pattern]);

$items = [];
foreach ($stmt->fetchAll() as $row) {
    $items[] = [
        'id'              => (int)$row['id'],
        'name'            => $row['name'],
        'slug'            => $row['slug'],
        'unit'            => $row['unit'],
        'price'           => (float)$row['price'],
        'effective_price' => effective_price($row),
        'formatted_price' => format_bdt(effective_price($row)),
        'image_url'       => product_image($row['image_url']),
        'url'             => url('product.php?slug=' . urlencode($row['slug'])),
    ];
}

echo json_encode(['ok' => true, 'items' => $items]);
