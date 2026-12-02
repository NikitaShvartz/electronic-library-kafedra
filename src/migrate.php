<?php

declare(strict_types=1);

use Library\Database;

require_once __DIR__ . '/Database.php';

$database = Database::connect();
$database->beginTransaction();
$database->exec(
    'CREATE TABLE IF NOT EXISTS books (
        id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        title text NOT NULL,
        author text NOT NULL,
        available_copies integer NOT NULL CHECK (available_copies >= 0)
    )'
);
$database->exec(
    'ALTER TABLE books
        ADD COLUMN IF NOT EXISTS publication_year integer,
        ADD COLUMN IF NOT EXISTS category text,
        ADD COLUMN IF NOT EXISTS total_copies integer CHECK (total_copies >= available_copies)'
);
$database->exec('UPDATE books SET total_copies = available_copies WHERE total_copies IS NULL');
$database->exec('ALTER TABLE books ALTER COLUMN total_copies SET NOT NULL');
$database->commit();
