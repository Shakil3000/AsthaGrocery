<?php
/**
 * Astha Grocery - JSON Categories API Endpoint
 * GET /api/categories.php
 */

declare(strict_types=1);

define('ASTHA_API_MODE', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/components.php';

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$rows = db()->query(
    'SELECT c.id, c.name, c.slug, c.description, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.name ASC'
)->fetchAll();

$items = [];
foreach ($rows as $row) {
    $theme = category_theme((string)$row['slug']);
    $items[] = [
        'id'            => (int)$row['id'],
        'name'          => (string)$row['name'],
        'slug'          => (string)$row['slug'],
        'description'   => $row['description'] !== null ? (string)$row['description'] : '',
        'product_count' => (int)$row['product_count'],
        'color'         => $theme['bg'],
        'url'           => url('products.php?category=' . urlencode((string)$row['slug'])),
    ];
}

json_response([
    'ok'    => true,
    'count' => count($items),
    'items' => $items,
]);
