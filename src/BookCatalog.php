<?php

declare(strict_types=1);

namespace Library;

use PDO;

final class BookCatalog
{
    private const SELECT_BOOKS = 'SELECT id, title, author, available_copies FROM books';

    public function __construct(private readonly PDO $database)
    {
    }

    /** @return list<array{id: int, title: string, author: string, available_copies: int}> */
    public function listBooks(): array
    {
        return $this->database->query(
            self::SELECT_BOOKS . ' ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array{id: int, title: string, author: string, available_copies: int}> */
    public function searchBooks(string $query): array
    {
        $pattern = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $statement = $this->database->prepare(
            self::SELECT_BOOKS . " WHERE title ILIKE ? ESCAPE '!' OR author ILIKE ? ESCAPE '!' ORDER BY id"
        );
        $statement->execute([$pattern, $pattern]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findBook(int $id): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, title, author, publication_year, category, total_copies, available_copies
             FROM books WHERE id = ?'
        );
        $statement->execute([$id]);
        $book = $statement->fetch(PDO::FETCH_ASSOC);

        return $book === false ? null : $book;
    }

    public function addBook(NewBook $book): array
    {
        $statement = $this->database->prepare(
            'INSERT INTO books (title, author, total_copies, available_copies)
             VALUES (?, ?, ?, ?) RETURNING id, title, author, total_copies, available_copies'
        );
        $statement->execute([$book->title, $book->author, $book->copies, $book->copies]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }
}
