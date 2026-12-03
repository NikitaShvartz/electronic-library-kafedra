<?php

declare(strict_types=1);

namespace Library\Tests;

use InvalidArgumentException;
use Library\NewBook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NewBookTest extends TestCase
{
    public function testAcceptsTitleAuthorAndPositiveCopyCount(): void
    {
        $book = NewBook::fromPayload(['title' => ' Test book ', 'author' => ' Test author ', 'total_copies' => 3]);

        self::assertSame(['Test book', 'Test author', 3], [$book->title, $book->author, $book->copies]);
    }

    #[DataProvider('invalidFields')]
    public function testRejectsInvalidInput(string $field, mixed $value): void
    {
        $payload = ['title' => 'Test book', 'author' => 'Test author', 'total_copies' => 3];
        $payload[$field] = $value;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($field);
        NewBook::fromPayload($payload);
    }

    public static function invalidFields(): iterable
    {
        yield ['title', null];
        yield ['author', '  '];
        yield ['total_copies', 0];
        yield ['total_copies', '3'];
        yield ['total_copies', 2147483648];
    }
}
