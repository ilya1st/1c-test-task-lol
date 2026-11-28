<?php

namespace Bitrix\Main;

use Bitrix\Main\DB\Connection;

/**
 * Harness replacement for \Bitrix\Main\Application: exposes the DB connection
 * built from the environment (see docker-compose.yml).
 */
class Application
{
    private static ?Connection $connection = null;

    public static function getInstance(): self
    {
        return new self();
    }

    public static function getConnection(): Connection
    {
        if (self::$connection === null) {
            self::$connection = new Connection(self::dbConfig());
        }

        return self::$connection;
    }

    /** Used by the tests to point the harness at another database. */
    public static function setConnection(Connection $connection): void
    {
        self::$connection = $connection;
    }

    private static function dbConfig(): array
    {
        return [
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: 5432,
            'name' => getenv('DB_NAME') ?: 'acme_discount',
            'user' => getenv('DB_USER') ?: 'postgres',
            'password' => getenv('DB_PASSWORD') ?: '',
        ];
    }
}
