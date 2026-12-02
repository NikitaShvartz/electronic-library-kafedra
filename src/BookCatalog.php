<?php

declare(strict_types=1);

namespace Library;

use PDO;

final class BookCatalog
{
    public function __construct(private readonly PDO $database)
    {
    }

    /** @return list<array{id: int, title: string, author: string, available_copies: int}> */
    public function listBooks(): array
    {
        return $this->database->query(
            'SELECT id, title, author, available_copies FROM books ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
