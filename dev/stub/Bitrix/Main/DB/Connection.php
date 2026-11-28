<?php

namespace Bitrix\Main\DB;

use PDO;
use RuntimeException;

/**
 * Minimal stand-in for the D7 DB connection: a PDO wrapper. The real class has
 * the same role, the module itself never talks to it directly (only through the
 * ORM), so only what the harness needs is implemented here.
 */
class Connection
{
    private PDO $pdo;

    public function __construct(array $config)
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $config['host'] ?? '127.0.0.1',
            (int)($config['port'] ?? 5432),
            $config['name'] ?? ''
        );

        $this->pdo = new PDO(
            $dsn,
            $config['user'] ?? 'postgres',
            $config['password'] ?? '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        // The application writes naive UTC timestamps; pin the session so that
        // CURRENT_TIMESTAMP agrees with them.
        $this->pdo->exec("SET TIME ZONE 'UTC'");
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        if (!$statement->execute(array_values($params))) {
            throw new RuntimeException('Query failed: ' . $sql . ' — ' . implode(', ', $statement->errorInfo()));
        }

        return $statement;
    }

    public function exec(string $sql): int
    {
        $affected = $this->pdo->exec($sql);

        return $affected === false ? 0 : $affected;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}
