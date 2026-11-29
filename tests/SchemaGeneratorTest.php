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
        self::assertStringContainsString('USER_ID integer NOT NULL', $statements[0]);
        self::assertStringContainsString('CODE varchar(32) NOT NULL', $statements[0]);
        // DATETIME, not TIMESTAMP: the latter saturates in 2038 on MySQL.
        self::assertStringContainsString('CREATED_AT datetime', $statements[0]);

        self::assertSame(
            'ALTER TABLE acme_discount_code ADD UNIQUE INDEX ux_acme_discount_code (CODE)',
            $statements[1]
        );
    }

    /**
     * The shipped Bitrix ORM does not expose "nullable" through getAttributes();
     * a field that only answers isNullable() must still produce NOT NULL. This
     * regression happened once against the real v25 kernel.
     */
    public function testNullableComesFromIsNullableWhenAttributesAreSilent(): void
    {
        $statements = SchemaGenerator::createStatements(
            OrmLikeTable::class,
            SchemaGenerator::ENGINE_MYSQL
        );

        self::assertStringContainsString('STRICT integer NOT NULL', $statements[0]);
        self::assertStringNotContainsString('LOOSE integer NOT NULL', $statements[0]);
    }

    public function testDropStatement(): void
    {
        self::assertSame(
            'DROP TABLE IF EXISTS acme_discount_code',
            SchemaGenerator::dropStatement(DiscountCodeTable::class)
        );
    }
}

/**
 * Table stub whose fields mimic the shipped ORM (see Tests\Orm\IntegerField).
 */
final class OrmLikeTable
{
    public static function getTableName(): string
    {
        return 'orm_like_probe';
    }

    /** @return array<int, object> */
    public static function getMap(): array
    {
        return [
            new \Tests\Orm\IntegerField('STRICT', false),
            new \Tests\Orm\IntegerField('LOOSE', true),
        ];
    }

    /** @return array<int, array> */
    public static function getIndexes(): array
    {
        return [];
    }
}
