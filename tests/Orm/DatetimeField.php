<?php

namespace Tests\Orm;

/**
 * Field shape of the shipped Bitrix ORM for datetimes: nothing about the column
 * comes out of getAttributes(). The short class name must be DatetimeField,
 * which is what SchemaGenerator keys its type table on.
 */
final class DatetimeField
{
    public function __construct(private string $name, private bool $nullable = false)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @return array<string, mixed> deliberately empty, like the real ORM */
    public function getAttributes(): array
    {
        return [];
    }

    public function isNullable(): bool
    {
        return $this->nullable;
    }
}
