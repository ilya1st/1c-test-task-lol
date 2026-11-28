<?php

/**
 * Shared helper: reads the DB config from the environment and creates the
 * database when it does not exist yet (only the server is assumed to run).
 * Used by bin/migrate.php and by the PHPUnit bootstrap.
 */

require_once __DIR__ . '/stub/autoload.php';

use Bitrix\Main\DB\Connection;

function acme_db_config(): array
{
    return [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: 5432,
        'name' => getenv('DB_NAME') ?: 'acme_discount',
        'user' => getenv('DB_USER') ?: 'postgres',
        'password' => getenv('DB_PASSWORD') ?: '',
    ];
}

/** @return Connection a working connection to the configured database */
function acme_connect(array $config): Connection
{
    try {
        return new Connection($config);
    } catch (PDOException $e) {
        $maintenance = new Connection(array_merge($config, ['name' => 'postgres']));

        $exists = $maintenance
            ->query('SELECT 1 FROM pg_database WHERE datname = ?', [$config['name']])
            ->fetch();

        if (!$exists) {
            // Identifiers cannot be parameterized.
            $maintenance->exec(sprintf(
                'CREATE DATABASE "%s" ENCODING %s',
                str_replace('"', '""', $config['name']),
                "'UTF8'"
            ));
        }

        return new Connection($config);
    }
}
