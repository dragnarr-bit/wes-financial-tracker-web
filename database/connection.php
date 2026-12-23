<?php
function budgetConnection(bool $withDatabase = true): PDO {
    $config = require __DIR__ . '/config.php';
    if (!preg_match('/^[A-Za-z0-9_]+$/', $config['database'])) {
        throw new RuntimeException('Invalid database name.');
    }
    $dsn = 'mysql:host=' . $config['host'] . ';port=' . (int)$config['port'] . ';charset=utf8mb4';
    if ($withDatabase) $dsn .= ';dbname=' . $config['database'];
    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
