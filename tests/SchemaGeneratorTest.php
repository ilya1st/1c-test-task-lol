<?php

namespace Tests;

use Acme\Discount\Entity\DiscountCodeTable;
use Acme\Discount\Entity\SchemaGenerator;
use PHPUnit\Framework\TestCase;

/**
 * The structure of the storage is defined once, in the ORM map; these tests keep
 * both DDL dialects honest.
 */
final class SchemaGeneratorTest extends TestCase
{
    public function testPostgresDdl(): void
    {
        $statements = SchemaGenerator::createStatements(
            DiscountCodeTable::class,
            SchemaGenerator::ENGINE_POSTGRESQL
        );

        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS acme_discount_code', $statements[0]);
        // Column names are quoted for PostgreSQL: unquoted ones would be folded
        // to lower case and stop matching what the ORM sends.
        self::assertStringContainsString('"ID" bigserial PRIMARY KEY', $statements[0]);
        self::assertStringContainsString('"USER_ID" integer NOT NULL', $statements[0]);
        self::assertStringContainsString('"CODE" varchar(32) NOT NULL', $statements[0]);
        self::assertStringContainsString(
            '"CREATED_AT" timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP',
            $statements[0]
        );

        self::assertStringContainsString(
            'CREATE UNIQUE INDEX IF NOT EXISTS ux_acme_discount_code ON acme_discount_code ("CODE")',
            $statements[1]
        );
        self::assertStringContainsString(
            'CREATE INDEX IF NOT EXISTS ix_acme_discount_user_created'
                . ' ON acme_discount_code ("USER_ID", "CREATED_AT")',
            $statements[2]
        );
    }

    public function testMysqlDdl(): void
    {
        $statements = SchemaGenerator::createStatements(
            DiscountCodeTable::class,
            SchemaGenerator::ENGINE_MYSQL
        );

        self::assertStringContainsString('CREATE TABLE acme_discount_code', $statements[0]);
        self::assertStringContainsString(
            'ID integer NOT NULL AUTO_INCREMENT PRIMARY KEY',
            $statements[0]
        );

        self::assertSame(
            'ALTER TABLE acme_discount_code ADD UNIQUE INDEX ux_acme_discount_code (CODE)',
            $statements[1]
        );
    }

    public function testDropStatement(): void
    {
        self::assertSame(
            'DROP TABLE IF EXISTS acme_discount_code',
            SchemaGenerator::dropStatement(DiscountCodeTable::class)
        );
    }
}
