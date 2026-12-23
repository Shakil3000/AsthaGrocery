<?php
/**
 * Astha Grocery - Authentication, Session Timeout, Brute-Force Throttle & Hybrid JWT Auth
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/jwt.php';

/** Enforce idle timeout and absolute max lifetime on active PHP sessions. */
function enforce_session_lifetime(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['user_id'])) {
        return;
    }

    $now = time();
    $createdAt = (int)($_SESSION['auth_created_at'] ?? $now);
    $lastActive = (int)($_SESSION['last_activity'] ?? $now);

    if (($now - $lastActive) > SESSION_IDLE_TIMEOUT || ($now - $createdAt) > SESSION_MAX_LIFETIME) {
        logout_user();
        if (PHP_SAPI !== 'cli') {
            session_start();
            flash_set('info', 'Your session expired. Please sign in again.');
        }
        return;
    }

    $_SESSION['last_activity'] = $now;
}

/** Resolve client IP address for rate-limit tracking. */
function client_ip_address(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Check if login is temporarily throttled after repeated failures. Returns remaining seconds (0 = allowed). */
function login_lockout_remaining(string $email = ''): int
{
    $normEmail = strtolower(trim($email));
    try {
        $stmt = db()->prepare(
            'SELECT locked_until FROM login_attempts WHERE ip_address = :ip AND email = :email LIMIT 1'
        );
        $stmt->execute(['ip' => client_ip_address(), 'email' => $normEmail]);
        $lockedUntil = $stmt->fetchColumn();
        if ($lockedUntil) {
            $ts = strtotime((string)$lockedUntil);
            if ($ts !== false && $ts > time()) {
                return $ts - time();
            }
        }
        return 0;
    } catch (Throwable $ex) {
        // Graceful fallback to session throttle if login_attempts table is not migrated yet
        $lockUntil = (int)($_SESSION['login_lock_until'] ?? 0);
        if ($lockUntil > time()) {
            return $lockUntil - time();
        }
        if ($lockUntil > 0) {
            unset($_SESSION['login_lock_until'], $_SESSION['login_failures']);
        }
        return 0;
    }
}

/** Record a failed login attempt and trigger lockout when threshold reached. */
function login_record_failure(string $email = ''): void
{
    $normEmail = strtolower(trim($email));
    try {
        $ip = client_ip_address();
        $stmt = db()->prepare(
            'INSERT INTO login_attempts (ip_address, email, attempts, locked_until)
             VALUES (:ip, :email, 1, NULL)
             ON DUPLICATE KEY UPDATE
                 attempts = IF(locked_until IS NOT NULL AND locked_until <= NOW(), 1, attempts + 1),
                 locked_until = IF(
                     IF(locked_until IS NOT NULL AND locked_until <= NOW(), 1, attempts + 1) >= :max_attempts,
                     DATE_ADD(NOW(), INTERVAL :lock_secs SECOND),
                     NULL
                 )'
        );
        $stmt->execute([
            'ip'           => $ip,
            'email'        => $normEmail,
            'max_attempts' => LOGIN_MAX_ATTEMPTS,
            'lock_secs'    => LOGIN_LOCKOUT_SECONDS,
        ]);
        return;
    } catch (Throwable $ex) {
        // Graceful fallback to session throttle
        $fails = (int)($_SESSION['login_failures'] ?? 0) + 1;
        $_SESSION['login_failures'] = $fails;
        if ($fails >= LOGIN_MAX_ATTEMPTS) {
            $_SESSION['login_lock_until'] = time() + LOGIN_LOCKOUT_SECONDS;
        }
    }
}

/** Clear login failure counters on successful authentication. */
function login_clear_failures(string $email = ''): void
{
    $normEmail = strtolower(trim($email));
    try {
        $stmt = db()->prepare('DELETE FROM login_attempts WHERE ip_address = :ip AND (email = :email OR email = "")');
        $stmt->execute(['ip' => client_ip_address(), 'email' => $normEmail]);
    } catch (Throwable $ex) {
        // Ignore if table not migrated
    }
    unset($_SESSION['login_failures'], $_SESSION['login_lock_until']);
}

/** Return the logged-in user row (cached per request) via PHP Session or Bearer JWT. */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    enforce_session_lifetime();

    $userId = null;
    $sessionUid = $_SESSION['user_id'] ?? null;
    if ($sessionUid) {
        $userId = (int)$sessionUid;
    } elseif (($token = jwt_bearer_token()) !== null) {
        $claims = jwt_decode($token);
        if ($claims !== null && !empty($claims['sub'])) {
            $userId = (int)$claims['sub'];
        }
    }

    if (!$userId) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, phone, address, role, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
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

/** Establish an authenticated session, regenerate ID, clear throttle & merge guest cart. */
function login_user(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $now = time();
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['auth_created_at'] = $now;
    $_SESSION['last_activity'] = $now;
    login_clear_failures((string)($user['email'] ?? ''));

    if (function_exists('cart_merge_guest_into_db')) {
        cart_merge_guest_into_db((int)$user['id']);
    }
}

/** Log out and clear session cookies cleanly. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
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
