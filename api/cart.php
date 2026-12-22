<?php
/**
 * Astha Grocery - JSON Cart API Endpoint
 * POST /api/cart.php { action: add|update|remove, product_id, quantity, csrf_token }
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

if (!is_post()) {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token. Please refresh the page.']);
    exit;
}

$action = (string)($_POST['action'] ?? 'add');
$productId = (int)($_POST['product_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 1);

if ($productId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid product ID.']);
    exit;
}

if ($action === 'add') {
    $result = cart_add($productId, $quantity);
} elseif ($action === 'update') {
    $result = cart_update($productId, $quantity);
} elseif ($action === 'remove') {
    $result = cart_remove($productId);
} else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Unsupported cart action.']);
    exit;
}

$summary = cart_summary();

echo json_encode([
    'ok'           => $result['ok'],
    'message'      => $result['message'],
    'count'        => $summary['count'],
    'subtotal'     => $summary['subtotal'],
    'delivery_fee' => $summary['delivery_fee'],
    'total'        => $summary['total'],
]);
