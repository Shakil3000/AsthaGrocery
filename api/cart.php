<?php
/**
 * Astha Grocery - JSON Cart API Endpoint (Session+CSRF OR Bearer JWT)
 * GET  /api/cart.php
 * POST /api/cart.php { action: add|update|remove|clear, product_id, quantity, csrf_token }
 */

declare(strict_types=1);

define('ASTHA_API_MODE', true);

// Prevent PHP notices/deprecations from corrupting JSON responses
@ini_set('display_errors', '0');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/jwt.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

try {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'GET') {
        $summary = cart_summary();
        json_response([
            'ok'           => true,
            'count'        => $summary['count'],
            'subtotal'     => $summary['subtotal'],
            'delivery_fee' => $summary['delivery_fee'],
            'total'        => $summary['total'],
            'items'        => $summary['items'],
        ]);
    }

    if ($method !== 'POST') {
        json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
    }

    $input = request_input();
    $bearer = jwt_bearer_token();
    $jwtValid = ($bearer !== null && jwt_decode($bearer) !== null);
    $csrfProvided = isset($input['csrf_token']) ? (string)$input['csrf_token'] : null;

    if (!$jwtValid && !verify_csrf($csrfProvided)) {
        json_response(['ok' => false, 'message' => 'Your session token expired. Please refresh the page and try again.'], 403);
    }

    $action = strtolower(trim((string)($input['action'] ?? 'add')));
    $productId = (int)($input['product_id'] ?? 0);
    $quantity = max(0, (int)($input['quantity'] ?? 1));

    if ($action === 'clear') {
        cart_clear();
        $result = ['ok' => true, 'message' => 'Your cart has been cleared.'];
    } else {
        if ($productId <= 0) {
            json_response(['ok' => false, 'message' => 'Invalid product ID.'], 400);
        }

        if ($action === 'add') {
            $result = cart_add($productId, max(1, $quantity));
        } elseif ($action === 'update') {
            $result = cart_update($productId, $quantity);
        } elseif ($action === 'remove') {
            $result = cart_remove($productId);
        } else {
            json_response(['ok' => false, 'message' => 'Unsupported cart action.'], 400);
        }
    }

    $summary = cart_summary();

    json_response([
        'ok'           => (bool)$result['ok'],
        'message'      => (string)$result['message'],
        'count'        => $summary['count'],
        'subtotal'     => $summary['subtotal'],
        'delivery_fee' => $summary['delivery_fee'],
        'total'        => $summary['total'],
    ]);
} catch (Throwable $ex) {
    error_log('Cart API error: ' . $ex->getMessage());
    json_response([
        'ok'      => false,
        'message' => APP_DEBUG ? 'Cart error: ' . $ex->getMessage() : 'Could not update cart right now.',
    ], 500);
}
