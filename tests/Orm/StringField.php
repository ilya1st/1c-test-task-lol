<?php

namespace Tests\Orm;

/**
 * Field shape of the shipped Bitrix ORM for strings: getAttributes() stays
 * empty and the declared length is answered by getSize() only — which is where
 * SchemaGenerator has to look, otherwise varchar columns silently become 255.
 * The short class name must be StringField, which is what SchemaGenerator keys
 * its type table on.
 */
final class StringField
{
    public function __construct(
        private string $name,
        private int $size,
        private bool $nullable = false
    ) {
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

    public function getSize(): int
    {
        return $this->size;
    }

    public function isNullable(): bool
    {
        return $this->nullable;
    }
}
