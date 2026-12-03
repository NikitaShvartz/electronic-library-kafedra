<?php

declare(strict_types=1);

use Library\Database;

require_once __DIR__ . '/../src/Database.php';

$expectResponse = static function (string $baseUrl, string $path, int $status, array $expected): void {
    $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
    $body = file_get_contents($baseUrl . $path, false, $context);
    $actualStatus = $http_response_header[0] ?? 'No HTTP response';
    $data = is_string($body) ? json_decode($body, true, flags: JSON_THROW_ON_ERROR) : null;

    if (!str_contains($actualStatus, " $status ") || $data !== $expected) {
        throw new RuntimeException("$path: expected HTTP $status, received $actualStatus with body $body");
    }
};

$baseUrl = $argv[1] ?? throw new InvalidArgumentException('Provide the URL of the test app');
$database = Database::connect();
$expectResponse($baseUrl, '/books', 200, []);

$first = ['id' => 1, 'title' => 'Dead Souls', 'author' => 'Nikolai Gogol', 'available_copies' => 2];
$second = ['id' => 2, 'title' => 'War and Peace', 'author' => 'Leo Tolstoy', 'available_copies' => 0];
$database->exec(
    "INSERT INTO books (title, author, publication_year, category, total_copies, available_copies)
     VALUES ('Dead Souls', 'Nikolai Gogol', 1842, 'Fiction', 3, 2),
            ('War and Peace', 'Leo Tolstoy', 1869, 'Fiction', 1, 0)"
);

$expectResponse($baseUrl, '/books', 200, [$first, $second]);
echo "US01: empty and populated catalogs passed\n";

$expectResponse($baseUrl, '/books?q=dEaD', 200, [$first]);
$expectResponse($baseUrl, '/books?q=tOLsToY', 200, [$second]);
$expectResponse($baseUrl, '/books?q=missing', 200, []);
echo "US02: title, author and no-match searches passed\n";

$expectResponse($baseUrl, '/books/1', 200, [
    'id' => 1,
    'title' => 'Dead Souls',
    'author' => 'Nikolai Gogol',
    'publication_year' => 1842,
    'category' => 'Fiction',
    'total_copies' => 3,
    'available_copies' => 2,
]);
$expectResponse($baseUrl, '/books/9999', 404, ['error' => 'not_found']);
echo "US03: existing and missing book details passed\n";
