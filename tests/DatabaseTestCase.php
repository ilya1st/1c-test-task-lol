<?php

namespace Tests;

use Acme\Discount\Entity\DiscountCodeTable;
use Acme\Discount\Entity\SchemaGenerator;
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use PHPUnit\Framework\TestCase;

/**
 * Base for tests that touch the table: the structure is created once per process,
 * every test starts from an empty table and default module options.
 */
abstract class DatabaseTestCase extends TestCase
{
    private static bool $schemaReady = false;

    protected function setUp(): void
    {
        $this->createSchemaOnce();

        Application::getConnection()->query(
            'TRUNCATE TABLE ' . DiscountCodeTable::TABLE_NAME . ' RESTART IDENTITY'
        );

        // The harness keeps Option::set() in memory; do not leak it between tests.
        Option::delete('acme.discount');
    }

    /** Inserts a code as if it had been issued $ageSeconds ago. */
    protected function insertCode(int $userId, string $code, int $percent, int $ageSeconds): int
    {
        // Column names are quoted: PostgreSQL folds unquoted identifiers to
        // lower case, while the table was created with upper-case ones.
        $statement = Application::getConnection()->query(
            'INSERT INTO ' . DiscountCodeTable::TABLE_NAME
                . ' ("USER_ID", "CODE", "DISCOUNT_PERCENT", "CREATED_AT") VALUES (?, ?, ?, ?)'
                . ' RETURNING "ID"',
            [$userId, $code, $percent, gmdate('Y-m-d H:i:s', time() - $ageSeconds)]
        );

        return (int)$statement->fetchColumn();
    }

    private function createSchemaOnce(): void
    {
        if (self::$schemaReady) {
            return;
        }

        foreach (SchemaGenerator::createStatements(DiscountCodeTable::class, 'postgresql') as $sql) {
            Application::getConnection()->query($sql);
        }

        self::$schemaReady = true;
    }
}
