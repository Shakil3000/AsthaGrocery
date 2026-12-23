<?php
/**
 * Astha Grocery - JSON Auth API Endpoint (Session Cookie + HS256 JWT)
 * GET  /api/auth.php                      -> current user (401 if guest)
 * POST /api/auth.php { action: login }    -> issues HttpOnly session + Bearer JWT
 * POST /api/auth.php { action: register } -> creates customer, logs in + issues JWT
 * POST /api/auth.php { action: logout }   -> clears session cookie
 */

declare(strict_types=1);

define('ASTHA_API_MODE', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/jwt.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$sanitizeUser = static function (array $u): array {
    return [
        'id'      => (int)$u['id'],
        'name'    => (string)$u['name'],
        'email'   => (string)$u['email'],
        'phone'   => (string)($u['phone'] ?? ''),
        'address' => (string)($u['address'] ?? ''),
        'role'    => (string)($u['role'] ?? 'customer'),
    ];
};

if ($method === 'GET') {
    $user = current_user();
    if ($user === null) {
        json_response(['ok' => false, 'authenticated' => false, 'message' => 'Not authenticated.'], 401);
    }
    json_response([
        'ok'            => true,
        'authenticated' => true,
        'auth_method'   => jwt_bearer_token() !== null ? 'jwt' : 'session',
        'user'          => $sanitizeUser($user),
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$input = request_input();
$action = strtolower(trim((string)($input['action'] ?? 'login')));

if ($action === 'logout') {
    logout_user();
    json_response(['ok' => true, 'message' => 'Signed out.']);
}

if ($action === 'login') {
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');

    $lockRemaining = login_lockout_remaining($email);
    if ($lockRemaining > 0) {
        json_response([
            'ok'          => false,
            'message'     => 'Too many failed login attempts. Try again later.',
            'retry_after' => $lockRemaining,
        ], 429);
    }

    if ($email === '' || $password === '') {
        json_response(['ok' => false, 'message' => 'Email and password are required.'], 400);
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        login_record_failure($email);
        $afterLock = login_lockout_remaining($email);
        json_response([
            'ok'          => false,
            'message'     => $afterLock > 0
                ? 'Too many failed attempts. Sign-in temporarily locked.'
                : 'Invalid email or password.',
            'retry_after' => $afterLock > 0 ? $afterLock : null,
        ], $afterLock > 0 ? 429 : 401);
    }

    login_user($user);
    $token = jwt_issue_for_user($user);

    json_response([
        'ok'         => true,
        'token_type' => 'Bearer',
        'token'      => $token,
        'expires_in' => JWT_TTL,
        'csrf_token' => csrf_token(),
        'user'       => $sanitizeUser($user),
    ]);
}

if ($action === 'register') {
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $phone = trim((string)($input['phone'] ?? ''));
    $address = trim((string)($input['address'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if (mb_strlen($name) < 2) {
        json_response(['ok' => false, 'message' => 'Please enter your full name.'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'message' => 'Please enter a valid email address.'], 400);
    }
    if (strlen($password) < 6) {
        json_response(['ok' => false, 'message' => 'Password must be at least 6 characters.'], 400);
    }

    $exists = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $exists->execute(['email' => $email]);
    if ($exists->fetch()) {
        json_response(['ok' => false, 'message' => 'An account with this email already exists.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = db()->prepare(
        'INSERT INTO users (name, email, phone, address, password_hash, role)
         VALUES (:name, :email, :phone, :address, :hash, :role)'
    );
    $ins->execute([
        'name'    => $name,
        'email'   => $email,
        'phone'   => $phone !== '' ? $phone : null,
        'address' => $address !== '' ? $address : null,
        'hash'    => $hash,
        'role'    => 'customer',
    ]);

    $newUser = [
        'id'      => (int)db()->lastInsertId(),
        'name'    => $name,
        'email'   => $email,
        'phone'   => $phone,
        'address' => $address,
        'role'    => 'customer',
    ];
    login_user($newUser);
    $token = jwt_issue_for_user($newUser);

    json_response([
        'ok'         => true,
        'message'    => 'Account created successfully.',
        'token_type' => 'Bearer',
        'token'      => $token,
        'expires_in' => JWT_TTL,
        'csrf_token' => csrf_token(),
        'user'       => $sanitizeUser($newUser),
    ], 201);
}

json_response(['ok' => false, 'message' => 'Unsupported auth action.'], 400);
