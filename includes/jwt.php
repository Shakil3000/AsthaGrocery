<?php
/**
 * Astha Grocery - Zero-Dependency HS256 JWT Helper
 * Used for stateless REST API auth (/api/auth.php, /api/cart.php, future mobile/SPA).
 * Compatible with PHP 7.4–8.3 on XAMPP without Composer.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder > 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

/** Issue a signed HS256 JWT for the given claims. */
function jwt_encode(array $claims, ?int $ttl = null, ?string $secret = null): string
{
    $now = time();
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload = array_merge([
        'iss' => JWT_ISSUER,
        'iat' => $now,
        'nbf' => $now,
        'exp' => $now + ($ttl ?? JWT_TTL),
    ], $claims);

    $segments = [
        base64url_encode((string)json_encode($header, JSON_UNESCAPED_SLASHES)),
        base64url_encode((string)json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ];
    $signingInput = implode('.', $segments);
    $signature = hash_hmac('sha256', $signingInput, $secret ?? JWT_SECRET, true);
    $segments[] = base64url_encode($signature);

    return implode('.', $segments);
}

/** Verify and decode an HS256 JWT; returns payload array or null if invalid/expired. */
function jwt_decode(string $token, ?string $secret = null): ?array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 3) {
        return null;
    }

    [$h64, $p64, $s64] = $parts;
    $header = json_decode(base64url_decode($h64), true);
    if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256' || ($header['typ'] ?? '') !== 'JWT') {
        return null;
    }

    $expectedSig = base64url_encode(hash_hmac('sha256', $h64 . '.' . $p64, $secret ?? JWT_SECRET, true));
    if (!hash_equals($expectedSig, $s64)) {
        return null;
    }

    $payload = json_decode(base64url_decode($p64), true);
    if (!is_array($payload)) {
        return null;
    }

    $now = time();
    if (isset($payload['nbf']) && (int)$payload['nbf'] > $now + 5) {
        return null;
    }
    if (isset($payload['exp']) && (int)$payload['exp'] < $now) {
        return null;
    }
    if (isset($payload['iss']) && $payload['iss'] !== JWT_ISSUER) {
        return null;
    }

    return $payload;
}

/** Extract Bearer token from HTTP Authorization header, if present. */
function jwt_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $k => $v) {
            if (strtolower((string)$k) === 'authorization') {
                $header = (string)$v;
                break;
            }
        }
    }

    if (preg_match('/^\s*Bearer\s+([A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)\s*$/i', $header, $m)) {
        return $m[1];
    }
    return null;
}

/** Convenience wrapper: issue a standard user access token. */
function jwt_issue_for_user(array $user): string
{
    return jwt_encode([
        'sub'   => (int)$user['id'],
        'email' => (string)$user['email'],
        'name'  => (string)$user['name'],
        'role'  => (string)($user['role'] ?? 'customer'),
    ]);
}
