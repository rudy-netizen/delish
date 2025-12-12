<?php

function get_db_connection() {
    static $pdo = null;

    if ($pdo === null) {
        $config = require __DIR__ . '/../../config/app.php';

        $dsn = 'mysql:host=' . $config['db']['host'] . ';dbname=' . $config['db']['name'] . ';charset=utf8mb4';

        try {
            $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            // In a real application, you'd want to log this error, not just echo it.
            // For now, this is fine for setup.
            die('Database connection failed: ' . $e->getMessage());
        }
    }

    return $pdo;
}
