<?php

declare(strict_types=1);

use Library\Database;

require_once __DIR__ . '/Database.php';

Database::connect()->exec(
    'CREATE TABLE IF NOT EXISTS books (
        id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        title text NOT NULL,
        author text NOT NULL,
        available_copies integer NOT NULL CHECK (available_copies >= 0)
    )'
);
