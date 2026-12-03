<?php

declare(strict_types=1);

use Library\BookCatalog;
use Library\Database;
use Library\LibrarianAuth;
use Library\NewBook;

header('Cache-Control: no-store');
if (!LibrarianAuth::hasActiveSession()) {
    http_response_code(401);
    $response = ['error' => 'authentication_required'];
    return;
}

$contentType = explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0];
if (strtolower(trim($contentType)) !== 'application/json') {
    http_response_code(415);
    $response = ['error' => 'unsupported_media_type'];
    return;
}

try {
    $body = file_get_contents('php://input', false, null, 0, 8193);
    if (!is_string($body) || strlen($body) > 8192) {
        throw new InvalidArgumentException('Request body must not exceed 8192 bytes');
    }

    $payload = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($payload)) {
        throw new InvalidArgumentException('Expected a JSON object');
    }

    $book = NewBook::fromPayload($payload);
    $response = (new BookCatalog(Database::connect()))->addBook($book);
    http_response_code(201);
    header('Location: /books/' . $response['id']);
} catch (JsonException) {
    http_response_code(400);
    $response = ['error' => 'invalid_request', 'message' => 'Malformed JSON'];
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $response = ['error' => 'invalid_request', 'message' => $exception->getMessage()];
} catch (RuntimeException) {
    error_log('Book could not be created');
    http_response_code(503);
    $response = ['error' => 'unavailable'];
}
