<?php

namespace Bitrix\Main\ORM\Data;

/**
 * Harness replacement for \Bitrix\Main\ORM\Data\Result: add() reports a failed
 * insert as an error Result instead of throwing, which is what the module relies
 * on when it retries a duplicated code.
 */
class Result
{
    private bool $success = true;
    private mixed $id = null;
    /** @var array<int, string> */
    private array $errors = [];

    public static function success(mixed $id = null): self
    {
        $result = new self();
        $result->id = $id;

        return $result;
    }

    public static function failure(string $message): self
    {
        $result = new self();
        $result->success = false;
        $result->errors[] = $message;

        return $result;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getId(): mixed
    {
        return $this->id;
    }

    /** @return array<int, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
