<?php
require __DIR__ . '/config.php';

apiCors();

try {
    $db = getDb();
    $db->query('SELECT 1');
    jsonResponse([
        'status' => 'success',
        'message' => 'PHP + MySQL connected',
        'database' => DB_NAME,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'status' => 'error',
        'message' => $e->getMessage(),
        'hint' => 'Import database/schema.sql in phpMyAdmin and copy config.local.php.example to config.local.php',
    ], 500);
}
