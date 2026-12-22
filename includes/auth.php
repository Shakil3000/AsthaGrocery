<?php
/**
 * Astha Grocery - Authentication & Authorization Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

/** Return the logged-in user row (cached per request) or null. */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, phone, address, role, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int)$userId]);
    $row = $stmt->fetch();

    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }

    $user = $row;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

/** Establish an authenticated session and regenerate ID against fixation. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];

    // Merge guest session cart into persistent DB cart
    if (function_exists('cart_merge_guest_into_db')) {
        cart_merge_guest_into_db((int)$user['id']);
    }
}

/** Log out and clear session cookies cleanly. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();
}

/** Require a signed-in user or redirect to login. */
function require_login(string $returnTo = ''): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    if ($returnTo !== '') {
        $_SESSION['intended_url'] = ltrim($returnTo, '/');
    }
    flash_set('info', 'Please sign in to continue.');
    redirect('login.php');
}

/** Require an authenticated admin or deny access. */
function require_admin(): array
{
    $user = current_user();
    if ($user === null) {
        $_SESSION['intended_url'] = 'admin/index.php';
        flash_set('info', 'Please sign in with an admin account.');
        redirect('login.php');
    }
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Access denied: Admin privileges required.');
    }
    return $user;
}
