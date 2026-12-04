<?php

declare(strict_types=1);

/** One PDO connection per request (PHP's equivalent of connection pooling). Opened only when first used. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $c = require __DIR__ . '/../Config/database.php';
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);

        try {
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
                // Same time zone as the app (APP_TIMEZONE), so saved scan times and "today" agree on any server.
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . date('P') . "'",
            ]);
        } catch (PDOException $e) {
            // Log the cause, but never show it to the user (it can reveal host/user names).
            error_log('Database connection failed: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed.');
        }

        return self::$pdo;
    }
}
