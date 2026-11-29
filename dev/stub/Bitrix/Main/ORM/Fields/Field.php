<?php

namespace Bitrix\Main\ORM\Fields;

/**
 * Base of the harness ORM fields. The real D7 constructor takes (Entity $table,
 * $title, array $reference); module code uses the core style
 * "new IntegerField('ID', [...])", so both call shapes are accepted here.
 */
abstract class Field
{
    protected string $name = '';

    /** @var array<string, mixed> */
    protected array $attributes = [];

    public function __construct(mixed $tableOrName = '', mixed $title = '', array $reference = [])
    {
        if (is_array($title)) {
            // new IntegerField('ID', ['primary' => true])
            $this->name = (string)$tableOrName;
            $this->attributes = $title;
        } else {
            // new IntegerField($entity, 'ID', [...])
            $this->name = (string)$title;
            $this->attributes = $reference;
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @return array<string, mixed> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /** Harness-only type used by the query builder: int|string|datetime. */
    abstract public function getDataType(): string;
}
