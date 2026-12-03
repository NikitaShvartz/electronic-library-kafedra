<?php

declare(strict_types=1);

namespace Library\Tests;

use Library\BookCatalog;
use Library\NewBook;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BookCatalogTest extends TestCase
{
    #[DataProvider('catalogRows')]
    public function testListsBooks(array $rows): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('fetchAll')->with(PDO::FETCH_ASSOC)->willReturn($rows);
        $database = $this->createMock(PDO::class);
        $database->expects(self::once())->method('query')->willReturn($statement);

        self::assertSame($rows, (new BookCatalog($database))->listBooks());
    }

    public static function catalogRows(): iterable
    {
        yield 'empty catalog' => [[]];
        yield 'two books' => [[
            ['id' => 1, 'title' => 'Капитанская дочка', 'author' => 'Александр Пушкин', 'available_copies' => 2],
            ['id' => 2, 'title' => 'Мёртвые души', 'author' => 'Николай Гоголь', 'available_copies' => 0],
        ]];
    }

    public function testSearchBindsLiteralPatternToBothFields(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with(['%a!%!_!!%', '%a!%!_!!%'])->willReturn(true);
        $statement->expects(self::once())->method('fetchAll')->with(PDO::FETCH_ASSOC)->willReturn([]);
        $database = $this->createMock(PDO::class);
        $database->expects(self::once())->method('prepare')->willReturn($statement);

        self::assertSame([], (new BookCatalog($database))->searchBooks('a%_!'));
    }

    #[DataProvider('bookDetails')]
    public function testFindsBookById(array|false $row): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with([1])->willReturn(true);
        $statement->expects(self::once())->method('fetch')->with(PDO::FETCH_ASSOC)->willReturn($row);
        $database = $this->createMock(PDO::class);
        $database->expects(self::once())->method('prepare')->willReturn($statement);

        self::assertSame($row === false ? null : $row, (new BookCatalog($database))->findBook(1));
    }

    public static function bookDetails(): iterable
    {
        yield 'missing book' => [false];
        yield 'existing book' => [[
            'id' => 1,
            'title' => 'Капитанская дочка',
            'author' => 'Александр Пушкин',
            'publication_year' => 1836,
            'category' => 'Художественная литература',
            'total_copies' => 3,
            'available_copies' => 2,
        ]];
    }

    public function testAddsBookWithAllCopiesAvailable(): void
    {
        $input = ['title' => 'Dead Souls', 'author' => 'Nikolai Gogol', 'total_copies' => 3];
        $saved = ['id' => 1] + $input + ['available_copies' => 3];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with(['Dead Souls', 'Nikolai Gogol', 3, 3])
            ->willReturn(true);
        $statement->expects(self::once())->method('fetch')->with(PDO::FETCH_ASSOC)->willReturn($saved);
        $database = $this->createMock(PDO::class);
        $database->expects(self::once())->method('prepare')->willReturn($statement);

        self::assertSame($saved, (new BookCatalog($database))->addBook(NewBook::fromPayload($input)));
    }
}
