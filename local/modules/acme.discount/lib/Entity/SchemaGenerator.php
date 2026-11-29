<?php

namespace Acme\Discount\Entity;

use RuntimeException;

/**
 * Turns DiscountCodeTable::getMap()/getIndexes() into DDL for MySQL and
 * PostgreSQL, so the Bitrix installer (install/index.php) and bin/migrate.php
 * of the standalone demo create exactly the same structure.
 *
 * Field attributes are read through the ORM field objects; when an attribute is
 * not exposed by the running ORM version the generator falls back to the
 * convention below (a column named ID is the serial primary key, everything
 * else stays nullable). The application always writes every column explicitly,
 * so a missing DEFAULT never affects behaviour.
 */
final class SchemaGenerator
{
    public const ENGINE_POSTGRESQL = 'postgresql';
    public const ENGINE_MYSQL = 'mysql';

    /** Short ORM field class => SQL type; a primary key becomes serial/bigserial. */
    private const TYPES = [
        'IntegerField' => 'integer',
        'StringField' => 'varchar',
        'DatetimeField' => 'timestamp',
    ];

    /**
     * @return array<int, string> CREATE TABLE followed by the index statements.
     */
    public static function createStatements(string $tableClass, string $engine): array
    {
        self::assertEngine($engine);

        $table = $tableClass::getTableName();
        $columns = [];
        // getMap() is written in the core style, as a plain list, so the column
        // name usually comes from the field itself; an associative map works too.
        foreach ($tableClass::getMap() as $name => $field) {
            $columns[] = self::columnDefinition(self::columnName($name, $field), $field, $engine);
        }

        $statements = [
            sprintf(
                "CREATE TABLE %s%s (\n    %s\n)",
                self::ifNotExists($engine),
                $table,
                implode(",\n    ", $columns)
            ),
        ];

        foreach ($tableClass::getIndexes() as $index) {
            $statements[] = self::indexStatement($table, $index, $engine);
        }

        return $statements;
    }

    public static function dropStatement(string $tableClass): string
    {
        return 'DROP TABLE IF EXISTS ' . $tableClass::getTableName();
    }

    /**
     * PostgreSQL supports "IF NOT EXISTS", MySQL does not: the installer simply
     * reports the duplicate error, which is why migrate.php can be re-run but a
     * repeated module install on MySQL needs the table dropped first.
     */
    public static function ifNotExists(string $engine): string
    {
        return $engine === self::ENGINE_POSTGRESQL ? 'IF NOT EXISTS ' : '';
    }

    /**
     * Column name of a map entry: the array key when the map is associative,
     * otherwise whatever the ORM field exposes as its name.
     *
     * @param int|string $key
     */
    private static function columnName($key, object $field): string
    {
        if (!is_int($key)) {
            return (string)$key;
        }

        foreach (['getName', 'getTitle'] as $accessor) {
            if (method_exists($field, $accessor)) {
                $value = $field->$accessor();
                if (is_scalar($value) && (string)$value !== '') {
                    return (string)$value;
                }
            }
        }

        throw new RuntimeException(
            'SchemaGenerator cannot resolve the column name of a getMap() entry.'
        );
    }

    /** @param object $field ORM field instance from getMap() */
    private static function columnDefinition(string $name, object $field, string $engine): string
    {
        $attributes = method_exists($field, 'getAttributes') ? (array)$field->getAttributes() : [];
        $shortName = substr(strrchr('\\' . get_class($field), '\\'), 1);
        $type = self::TYPES[$shortName] ?? throw new RuntimeException(
            sprintf('SchemaGenerator does not know the ORM field "%s".', $shortName)
        );

        $isPrimary = ($attributes['primary'] ?? false) || $name === 'ID';
        // The real ORM keeps nullable outside getAttributes() (isNullable()),
        // while plain arrays/harness fields expose it as an attribute.
        $nullable = method_exists($field, 'isNullable')
            ? (bool)$field->isNullable()
            : (bool)($attributes['nullable'] ?? true);

        $definition = self::ident($name, $engine) . ' ';

        if ($isPrimary && $engine === self::ENGINE_POSTGRESQL) {
            $definition .= 'bigserial PRIMARY KEY';
        } elseif ($isPrimary) {
            $definition .= sprintf('%s NOT NULL AUTO_INCREMENT PRIMARY KEY', $type);
        } else {
            $definition .= self::plainType($shortName, $type, $attributes, $engine);
            if (!$nullable) {
                $definition .= ' NOT NULL';
            }
            $default = $attributes['default_value'] ?? null;
            if ($default !== null && $engine === self::ENGINE_POSTGRESQL) {
                $definition .= ' DEFAULT ' . $default;
            } elseif ($default !== null) {
                $definition .= sprintf(' DEFAULT %s', $shortName === 'DatetimeField' ? 'CURRENT_TIMESTAMP' : "'{$default}'");
            }
        }

        return $definition;
    }

    private static function plainType(string $shortName, string $sql, array $attributes, string $engine): string
    {
        if ($shortName === 'StringField') {
            return sprintf('varchar(%d)', (int)($attributes['size'] ?? 255));
        }

        // MySQL TIMESTAMP is both limited to 2038 and silently rewrites the
        // first such column into "ON UPDATE CURRENT_TIMESTAMP" under some
        // server configs; DATETIME has neither problem.
        if ($shortName === 'DatetimeField' && $engine === self::ENGINE_MYSQL) {
            return 'datetime';
        }

        return $sql;
    }

    private static function indexStatement(string $table, array $index, string $engine): string
    {
        $columns = implode(', ', array_map(
            static fn(string $name): string => self::ident($name, $engine),
            $index['columns']
        ));
        $unique = !empty($index['unique']) ? 'UNIQUE ' : '';

        if ($engine === self::ENGINE_MYSQL) {
            return sprintf(
                'ALTER TABLE %s ADD %sINDEX %s (%s)',
                $table,
                $unique,
                $index['name'],
                $columns
            );
        }

        return sprintf(
            'CREATE %sINDEX %s%s ON %s (%s)',
            $unique,
            self::ifNotExists($engine),
            $index['name'],
            $table,
            $columns
        );
    }

    /**
     * PostgreSQL folds unquoted identifiers to lower case, while the ORM works
     * with upper-case column names, so its DDL has to quote them. MySQL is
     * case-insensitive for identifiers and chokes on double quotes (unless
     * ANSI_QUOTES), hence it gets them bare.
     */
    private static function ident(string $name, string $engine): string
    {
        return $engine === self::ENGINE_POSTGRESQL ? '"' . $name . '"' : $name;
    }

    private static function assertEngine(string $engine): void
    {
        if (!in_array($engine, [self::ENGINE_POSTGRESQL, self::ENGINE_MYSQL], true)) {
            throw new RuntimeException(sprintf('Unknown database engine "%s".', $engine));
        }
    }
}
