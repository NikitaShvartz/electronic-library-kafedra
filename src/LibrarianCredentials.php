<?php

declare(strict_types=1);

namespace Library;

final class LibrarianCredentials
{
    public static function matches(string $username, string $password, string $expectedUser, string $hash): bool
    {
        if ($expectedUser === '' || $hash === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            return false;
        }

        return password_verify($password, $hash) && hash_equals($expectedUser, $username);
    }
}
