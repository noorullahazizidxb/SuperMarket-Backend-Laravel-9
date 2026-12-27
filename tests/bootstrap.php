<?php

require __DIR__.'/../vendor/autoload.php';

// A container may export DB_DATABASE for the dev database; tests always use their own.
foreach (['DB_DATABASE' => 'rhdb_test', 'DB_CONNECTION' => 'mysql'] as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}
