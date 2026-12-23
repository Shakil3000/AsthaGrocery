<?php
/**
 * Astha Grocery - Common Helper Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

/** Escape text safely for HTML output (XSS protection). */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Build an application-relative URL that works in XAMPP subfolders or root. */
function url(string $path = ''): string
{
    $trimmed = ltrim($path, '/');
    if (BASE_URL === '') {
        return '/' . $trimmed;
    }
    return BASE_URL . ($trimmed !== '' ? '/' . $trimmed : '/');
}

/** Build a static asset URL under /assets/. */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Format a numeric amount in Bangladeshi Taka. */
function format_bdt(float $amount): string
{
    return ASTHA_CURRENCY_SYMBOL . number_format($amount, 2);
}

/** Effective unit price considering optional discount_price. */
function effective_price(array $product): float
{
    $price = (float)($product['price'] ?? 0);
    $discount = isset($product['discount_price']) && $product['discount_price'] !== null && $product['discount_price'] !== ''
        ? (float)$product['discount_price']
        : null;

    if ($discount !== null && $discount > 0 && $discount < $price) {
        return $discount;
    }
    return $price;
}

/** Calculate percentage discount if discounted, else 0. */
function discount_percent(array $product): int
{
    $price = (float)($product['price'] ?? 0);
    $eff = effective_price($product);
    if ($price <= 0 || $eff >= $price) {
        return 0;
    }
    return (int)round((($price - $eff) / $price) * 100);
}

/** Return product image URL or lightweight SVG placeholder. */
function product_image(?string $imageUrl): string
{
    if ($imageUrl !== null && trim($imageUrl) !== '') {
        if (preg_match('#^https?://#i', $imageUrl) === 1) {
            return $imageUrl;
        }
        return url(ltrim($imageUrl, '/'));
    }
    return asset('images/placeholder.svg');
}

/** Create a URL-safe slug from text. */
function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') !== '' ? trim($slug, '-') : 'item-' . time();
}

/** Redirect cleanly and stop execution. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Store a one-time flash message in session. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

/** Retrieve and clear all queued flash messages. */
function flash_pop_all(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

/** Get (or create) the session CSRF token. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Render a hidden CSRF input field for HTML forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Verify CSRF token from POST body or X-CSRF-Token header. */
function verify_csrf(?string $token = null): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $provided = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

    return is_string($expected)
        && $expected !== ''
        && is_string($provided)
        && hash_equals($expected, $provided);
}

/** Enforce valid CSRF token or abort with HTTP 403. */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        flash_set('error', 'Your session token expired. Please try again.');
        exit('Invalid CSRF token. Please go back, refresh, and try again.');
    }
}

/** Check whether the current HTTP request is POST. */
function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Allowed order status labels mapped cleanly for badges & dropdowns. */
function order_statuses(): array
{
    return [
        'pending'          => 'Pending',
        'confirmed'        => 'Confirmed',
        'processing'       => 'Processing',
        'out_for_delivery' => 'Out for Delivery',
        'delivered'        => 'Delivered',
        'cancelled'        => 'Cancelled',
    ];
}

/** Generate a unique readable order number (e.g. AST-20261222-A3F9). */
function generate_order_number(): string
{
    return 'AST-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/** Compute delivery fee (free above threshold, 0 on empty cart). */
function calculate_delivery_fee(float $subtotal): float
{
    if ($subtotal <= 0) {
        return 0.00;
    }
    if ($subtotal >= FREE_DELIVERY_THRESHOLD) {
        return 0.00;
    }
    return DELIVERY_FEE;
}

/** Emit a clean JSON response with proper status code and exit. */
function json_response(array $data, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Read a JSON request body safely (falls back to $_POST for form-encoded requests). */
function request_input(): array
{
    $ctype = (string)($_SERVER['CONTENT_TYPE'] ?? '');
    if (stripos($ctype, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = $raw !== false && $raw !== '' ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}
