<?php

namespace Models;

use PDO;

class Database
{

    private static ?PDO $pdo = null;

    /** Vrací jediné PDO připojení pro aktuální požadavek. */
    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $database = getenv('DB_NAME') ?: 'obj';
            $user = getenv('DB_USER') ?: 'obj';
            $password = getenv('DB_PASSWORD') ?: 'obj';
            $dsn = "mysql:host=$host;dbname=$database;charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            self::$pdo = new PDO($dsn, $user, $password, $options);
        }
        return self::$pdo;
    }
}