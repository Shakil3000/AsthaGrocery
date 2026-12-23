<?php
/**
 * Astha Grocery - JSON Live Search Endpoint
 * GET /api/search.php?q=<term>
 */

declare(strict_types=1);

define('ASTHA_API_MODE', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/components.php';

$q = trim((string)($_GET['q'] ?? ''));

if (mb_strlen($q) < 2) {
    json_response(['ok' => true, 'items' => []]);
}

$stmt = db()->prepare(
    'SELECT p.id, p.name, p.slug, p.unit, p.price, p.discount_price, p.image_url, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND (p.name LIKE :q OR p.description LIKE :q2)
     ORDER BY p.is_best_seller DESC, p.name ASC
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
        'image_url'       => theme_product_image($row),
        'url'             => url('product.php?slug=' . urlencode($row['slug'])),
    ];
}

json_response(['ok' => true, 'items' => $items]);
