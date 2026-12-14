<?php
declare(strict_types=1);

function app_signing_secret(): string
{
    foreach (['APP_SECRET', 'DB_PASS', 'TIDB_PASSWORD', 'PROJEK11_DB_PASS', 'PROJEK1_DB_PASS'] as $name) {
        $value = getenv($name);
        if ($value !== false && $value !== '') {
            return $value;
        }
    }

    return hash('sha256', __FILE__ . PHP_VERSION . php_uname());
}

function create_csrf_token(): string
{
    $payload = time() . '.' . bin2hex(random_bytes(16));
    $signature = hash_hmac('sha256', $payload, app_signing_secret());
    return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=') . '.' . $signature;
}

function verify_csrf_token(string $token): bool
{
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2) {
        return false;
    }

    $payload = base64_decode(strtr($parts[0], '-_', '+/'), true);
    if (!is_string($payload) || !preg_match('/^(\d+)\.([a-f0-9]{32})$/', $payload, $matches)) {
        return false;
    }

    $issuedAt = (int) $matches[1];
    if ($issuedAt > time() || time() - $issuedAt > 7200) {
        return false;
    }

    $expected = hash_hmac('sha256', $payload, app_signing_secret());
    return hash_equals($expected, $parts[1]);
}
