<?php

namespace Bitrix\Main\ORM\Query;

/**
 * Harness replacement for \Bitrix\Main\ORM\Query\Result. Rows are fetched
 * eagerly; fetch()/fetchAll() behave like the real cursor for the way the module
 * reads its queries (one row or a short list).
 */
class Result
{
    /** @var array<int, array<string, mixed>> */
    private array $rows;

    private int $position = 0;

    public function __construct(array $rows = [])
    {
        $this->rows = array_values($rows);
    }

    public function fetch(): ?array
    {
        return $this->rows[$this->position++] ?? null;
    }

    public function fetchAll(): array
    {
        $rows = array_slice($this->rows, $this->position);
        $this->position = count($this->rows);

        return $rows;
    }
}
