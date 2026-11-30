<?php

namespace Acme\Discount\Entity;

use RuntimeException;

/**
 * Turns DiscountCodeTable::getMap()/getIndexes() into DDL for MySQL and
 * PostgreSQL, so the Bitrix installer (install/index.php) and bin/migrate.php
 * of the standalone demo create exactly the same structure.
 *
 * Field values are read from the ORM field objects: the shipped kernel exposes
 * size/nullability/default through getSize()/isNullable()/getDefaultValue() and
 * not through getAttributes(), so a method always wins over an attribute. When
 * neither answers, the generator falls back to the convention below (a column
 * named ID is the serial primary key, everything else stays nullable). The
 * application always writes every column explicitly, so a missing DEFAULT never
 * affects behaviour.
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

    /** Fallback length of a varchar column, same as the ORM and MySQL default. */
    private const DEFAULT_VARCHAR_SIZE = 255;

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
            $definition .= self::plainType($shortName, $type, $field, $attributes, $engine);
            if (!$nullable) {
                $definition .= ' NOT NULL';
            }
            $default = self::sqlDefault($shortName, $attributes);
            if ($default !== null) {
                $definition .= ' DEFAULT ' . $default;
            }
        }

        return $definition;
    }

    /**
     * SQL text of the column DEFAULT, or null when the column gets none.
     *
     * A datetime column always defaults to CURRENT_TIMESTAMP by convention: the
     * ORM applies PHP field defaults before the values passed to add() (see
     * Entity::createObject), so 'default_value' => 'CURRENT_TIMESTAMP' in
     * getMap() is not an option — DatetimeField::cast() would try to parse it as
     * a date. The DDL default stays purely database-side; DiscountProvider
     * writes CREATED_AT itself.
     */
    private static function sqlDefault(string $shortName, array $attributes): ?string
    {
        if ($shortName === 'DatetimeField') {
            return 'CURRENT_TIMESTAMP';
        }

        $value = $attributes['default_value'] ?? null;
        if ($value === null) {
            return null;
        }

        // Numeric defaults go in bare, everything else is a string literal.
        return is_numeric($value) ? (string)$value : "'" . str_replace("'", "''", (string)$value) . "'";
    }

    /**
     * Declared length of a string column: getSize() is the only place where the
     * shipped ORM keeps it, getAttributes() is what harness/array fields have.
     */
    private static function fieldSize(object $field, array $attributes): int
    {
        if (method_exists($field, 'getSize')) {
            $size = (int)$field->getSize();
            if ($size > 0) {
                return $size;
            }
        }

        return (int)($attributes['size'] ?? self::DEFAULT_VARCHAR_SIZE);
    }

    private static function plainType(
        string $shortName,
        string $sql,
        object $field,
        array $attributes,
        string $engine
    ): string {
        if ($shortName === 'StringField') {
            return sprintf('varchar(%d)', self::fieldSize($field, $attributes));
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
