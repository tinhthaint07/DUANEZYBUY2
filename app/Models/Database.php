<?php

final class Database
{
    public static function connect(): PDO
    {
        $driver = getenv('DB_DRIVER') ?: 'mysql';
        if ($driver === 'sqlite') {
            return new PDO('sqlite:' . dirname(__DIR__, 2) . '/ezybuy.db', null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        if ($driver !== 'mysql') {
            throw new InvalidArgumentException('DB_DRIVER must be either mysql or sqlite.');
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $name = getenv('DB_NAME') ?: 'ezybuy';
        $user = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASS');
        $password = $password === false ? '' : $password;

        if (!preg_match('/\A[a-zA-Z0-9_.:-]+\z/', $host)) {
            throw new InvalidArgumentException('DB_HOST contains invalid characters.');
        }
        if (!preg_match('/\A[a-zA-Z0-9_]+\z/', $name)) {
            throw new InvalidArgumentException('DB_NAME contains invalid characters.');
        }

        return new PDO(
            "mysql:host=$host;dbname=$name;charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}
