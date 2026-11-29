<?php

namespace Tests\Orm;

/**
 * Field shape of the shipped Bitrix ORM: "nullable" is absent from
 * getAttributes() and only isNullable() answers. The short class name must be
 * IntegerField, which is what SchemaGenerator keys its type table on.
 */
final class IntegerField
{
    public function __construct(private string $name, private bool $nullable)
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
