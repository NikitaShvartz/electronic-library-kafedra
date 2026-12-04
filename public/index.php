<?php

declare(strict_types=1);

use Library\BookRoutes;
use Library\Database;
use Library\HealthCheck;
use Library\LibrarianAuth;

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/HealthCheck.php';
require_once __DIR__ . '/../src/BookCatalog.php';
require_once __DIR__ . '/../src/BookRoutes.php';
require_once __DIR__ . '/../src/LibrarianAuth.php';
require_once __DIR__ . '/../src/LibrarianCredentials.php';
require_once __DIR__ . '/../src/NewBook.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (in_array($path, ['/library.css', '/library.js'], true)) {
    return false;
}

if ($path === '/') {
    header('Vary: Accept');
}

if ($path === '/library' || ($path === '/' && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html'))) {
    if ($method !== 'GET' && $method !== 'HEAD') {
        header('Allow: GET, HEAD');
        http_response_code(405);
        return;
    }

    header('Content-Type: text/html; charset=utf-8');
    if ($method === 'GET') {
        readfile(__DIR__ . '/library.html');
    }
    return;
}

header('Content-Type: application/json; charset=utf-8');

switch ($path) {
    case '/librarian/login':
        $response = LibrarianAuth::login($method);
        break;
    case '/librarian/session':
        $response = LibrarianAuth::session($method);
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
        $response = BookRoutes::collection($method, $_GET['q'] ?? '');
        break;
    default:
        if (!is_string($path) || preg_match('~^/books/([1-9][0-9]*)(/availability)?$~D', $path, $matches) !== 1) {
            http_response_code(404);
            $response = ['error' => 'not_found'];
            break;
        }

        $response = BookRoutes::item($method, $matches[1], isset($matches[2]));
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
