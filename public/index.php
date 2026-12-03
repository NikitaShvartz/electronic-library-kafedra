<?php

declare(strict_types=1);

use Library\BookCatalog;
use Library\Database;
use Library\HealthCheck;
use Library\LibrarianAuth;

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/HealthCheck.php';
require_once __DIR__ . '/../src/BookCatalog.php';
require_once __DIR__ . '/../src/LibrarianAuth.php';
require_once __DIR__ . '/../src/LibrarianCredentials.php';
require_once __DIR__ . '/../src/NewBook.php';

header('Content-Type: application/json; charset=utf-8');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

switch ($path) {
    case '/librarian/login':
    case '/librarian/session':
        $response = LibrarianAuth::handle($path, $_SERVER['REQUEST_METHOD'] ?? 'GET');
        break;
    case '/':
        $response = ['name' => 'Электронная библиотека кафедры'];
        break;
    case '/health':
        $status = HealthCheck::statusCode(Database::connect(...));
        http_response_code($status);
        $response = ['status' => $status === 200 ? 'ok' : 'unavailable'];
        break;
    case '/books':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $response = require __DIR__ . '/../src/create-book.php';
            break;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET, POST');
            http_response_code(405);
            $response = ['error' => 'method_not_allowed'];
            break;
        }

        $query = $_GET['q'] ?? '';
        if (!is_string($query)) {
            http_response_code(400);
            $response = ['error' => 'invalid_query'];
            break;
        }

        try {
            $catalog = new BookCatalog(Database::connect());
            $query = trim($query);
            $response = $query === '' ? $catalog->listBooks() : $catalog->searchBooks($query);
        } catch (RuntimeException) {
            error_log('Book catalog could not be loaded');
            http_response_code(503);
            $response = ['error' => 'unavailable'];
        }
        break;
    default:
        if (!is_string($path) || preg_match('~^/books/([1-9][0-9]*)(/availability)?$~D', $path, $matches) !== 1) {
            http_response_code(404);
            $response = ['error' => 'not_found'];
            break;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            $response = ['error' => 'method_not_allowed'];
            break;
        }

        $checkAvailability = isset($matches[2]);
        if ($checkAvailability) {
            header('Cache-Control: no-store');
            if (!LibrarianAuth::hasActiveSession()) {
                http_response_code(401);
                $response = ['error' => 'authentication_required'];
                break;
            }
        }

        try {
            $id = filter_var($matches[1], FILTER_VALIDATE_INT);
            $book = $id === false ? null : (new BookCatalog(Database::connect()))->findBook($id);
            if ($book === null) {
                http_response_code(404);
                $response = ['error' => 'not_found'];
                break;
            }

            if (!$checkAvailability) {
                $response = $book;
                break;
            }

            $availableCopies = (int) $book['available_copies'];
            $response = ['available' => $availableCopies > 0, 'available_copies' => $availableCopies];
            if ($availableCopies === 0) {
                http_response_code(409);
                $response['error'] = 'no_available_copies';
            }
        } catch (RuntimeException) {
            error_log('Book details could not be loaded');
            http_response_code(503);
            $response = ['error' => 'unavailable'];
        }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
