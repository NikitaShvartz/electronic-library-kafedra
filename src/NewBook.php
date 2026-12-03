<?php

declare(strict_types=1);

namespace Library;

use InvalidArgumentException;

final readonly class NewBook
{
    private function __construct(public string $title, public string $author, public int $copies)
    {
    }

    public static function fromPayload(mixed $payload): self
    {
        $title = self::requiredText($payload['title'] ?? null, 'title');
        $author = self::requiredText($payload['author'] ?? null, 'author');
        $copies = $payload['total_copies'] ?? null;
        if (!is_int($copies) || $copies < 1 || $copies > 2147483647) {
            throw new InvalidArgumentException('total_copies must be an integer from 1 to 2147483647');
        }

        return new self($title, $author, $copies);
    }

    private static function requiredText(mixed $value, string $field): string
    {
        if (!is_string($value) || trim($value) === '' || str_contains($value, "\0")) {
            throw new InvalidArgumentException($field . ' must be a non-empty string');
        }

        return trim($value);
    }
}
