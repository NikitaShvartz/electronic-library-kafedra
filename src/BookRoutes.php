<?php

declare(strict_types=1);

namespace Library;

use RuntimeException;

final class BookRoutes
{
    public static function collection(string $method, mixed $query): array
    {
        if ($method === 'POST') {
            return require __DIR__ . '/create-book.php';
        }

        if ($method !== 'GET') {
            header('Allow: GET, POST');
            http_response_code(405);

            return ['error' => 'method_not_allowed'];
        }

        if (!is_string($query)) {
            http_response_code(400);

            return ['error' => 'invalid_query'];
        }

        try {
            $catalog = new BookCatalog(Database::connect());
            $query = trim($query);

            return $query === '' ? $catalog->listBooks() : $catalog->searchBooks($query);
        } catch (RuntimeException) {
            error_log('Book catalog could not be loaded');
            http_response_code(503);

            return ['error' => 'unavailable'];
        }
    }

    public static function item(string $method, string $rawId, bool $checkAvailability): array
    {
        if ($method !== 'GET') {
            header('Allow: GET');
            http_response_code(405);

            return ['error' => 'method_not_allowed'];
        }

        if ($checkAvailability) {
            header('Cache-Control: no-store');
            if (!LibrarianAuth::hasActiveSession()) {
                http_response_code(401);

                return ['error' => 'authentication_required'];
            }
        }

        try {
            $id = filter_var($rawId, FILTER_VALIDATE_INT);
            $book = $id === false ? null : (new BookCatalog(Database::connect()))->findBook($id);
            if ($book === null) {
                http_response_code(404);

                return ['error' => 'not_found'];
            }

            return $checkAvailability ? self::availability((int) $book['available_copies']) : $book;
        } catch (RuntimeException) {
            error_log('Book details could not be loaded');
            http_response_code(503);

            return ['error' => 'unavailable'];
        }
    }

    private static function availability(int $copies): array
    {
        if ($copies === 0) {
            http_response_code(409);

            return ['available' => false, 'available_copies' => 0, 'error' => 'no_available_copies'];
        }

        return ['available' => $copies > 0, 'available_copies' => $copies];
    }
}
