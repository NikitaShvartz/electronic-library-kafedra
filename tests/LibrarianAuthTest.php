<?php

declare(strict_types=1);

namespace Library\Tests;

use Library\LibrarianAuth;
use PHPUnit\Framework\TestCase;

final class LibrarianAuthTest extends TestCase
{
    public function testAcceptsMatchingCredentials(): void
    {
        $hash = password_hash('test-password', PASSWORD_DEFAULT);

        self::assertTrue(LibrarianAuth::matches('librarian', 'test-password', 'librarian', $hash));
    }

    public function testRejectsWrongCredentialsAndMissingConfiguration(): void
    {
        $hash = password_hash('test-password', PASSWORD_DEFAULT);

        self::assertFalse(LibrarianAuth::matches('librarian', 'wrong', 'librarian', $hash));
        self::assertFalse(LibrarianAuth::matches('other', 'test-password', 'librarian', $hash));
        self::assertFalse(LibrarianAuth::matches('librarian', 'test-password', 'librarian', ''));
    }

    public function testRejectsPasswordBeyondBcryptLimit(): void
    {
        $password = str_repeat('a', 72);
        $hash = password_hash($password, PASSWORD_DEFAULT);

        self::assertFalse(LibrarianAuth::matches('librarian', $password . 'b', 'librarian', $hash));
    }
}
