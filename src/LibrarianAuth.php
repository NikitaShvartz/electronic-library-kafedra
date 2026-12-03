<?php

declare(strict_types=1);

namespace Library;

final class LibrarianAuth
{
    public static function login(string $method): array
    {
        header('Cache-Control: no-store');
        if ($method !== 'POST') {
            return self::methodNotAllowed('POST');
        }

        $body = file_get_contents('php://input', false, null, 0, 8193);
        $credentials = is_string($body) && strlen($body) <= 8192 ? json_decode($body, true) : null;
        $username = $credentials['username'] ?? null;
        $password = $credentials['password'] ?? null;
        if (!is_string($username) || !is_string($password)) {
            http_response_code(400);

            return ['error' => 'invalid_request'];
        }

        $expectedUser = getenv('LIBRARIAN_USERNAME') ?: '';
        $hash = getenv('LIBRARIAN_PASSWORD_HASH') ?: '';
        if (!LibrarianCredentials::matches($username, $password, $expectedUser, $hash)) {
            http_response_code(401);

            return ['error' => 'invalid_credentials'];
        }

        if (!self::startSession() || !session_regenerate_id(true)) {
            http_response_code(503);

            return ['error' => 'unavailable'];
        }

        $_SESSION['librarian_until'] = time() + 1800;

        return ['role' => 'librarian'];
    }

    public static function session(string $method): array
    {
        header('Cache-Control: no-store');
        if ($method !== 'GET') {
            return self::methodNotAllowed('GET');
        }

        if (self::hasActiveSession()) {
            return ['role' => 'librarian'];
        }

        http_response_code(401);

        return ['error' => 'authentication_required'];
    }

    private static function methodNotAllowed(string $allowedMethod): array
    {
        header('Allow: ' . $allowedMethod);
        http_response_code(405);

        return ['error' => 'method_not_allowed'];
    }

    public static function hasActiveSession(): bool
    {
        return isset($_COOKIE['library_session']) && self::startSession() && self::isAuthorized();
    }

    private static function startSession(): bool
    {
        session_name('library_session');

        return session_start([
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_httponly' => true,
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_samesite' => 'Strict',
        ]);
    }

    private static function isAuthorized(): bool
    {
        return ($_SESSION['librarian_until'] ?? 0) > time();
    }
}
