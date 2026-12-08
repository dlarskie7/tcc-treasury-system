<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * One shared PDO connection (real prepared statements, exceptions on error).
 * Credentials come from config/env.php. Database details are logged, never shown to the browser.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            // The automated tests point the app at a separate database through this variable.
            $name = getenv('TREASURY_TEST_DB') ?: DB_NAME;
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . $name . ';charset=utf8mb4';

            try {
                self::$connection = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // Timestamps are read and NOW() is computed in Philippine time (UTC+8), whatever the server's own time zone is.
                self::$connection->exec("SET time_zone = '+08:00'");
            } catch (PDOException $e) {
                error_log('DB connection failed: ' . $e->getMessage());
                throw new \RuntimeException('A system error occurred. Please try again later.');
            }
        }
        return self::$connection;
    }
}
