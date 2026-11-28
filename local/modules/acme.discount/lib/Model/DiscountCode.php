<?php

namespace Acme\Discount\Model;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Immutable snapshot of an issued discount code.
 */
final class DiscountCode
{
    private int $id;
    private int $userId;
    private string $code;
    private int $discountPercent;
    private DateTimeImmutable $createdAt;

    public function __construct(
        int $id,
        int $userId,
        string $code,
        int $discountPercent,
        DateTimeImmutable $createdAt
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->code = $code;
        $this->discountPercent = $discountPercent;
        $this->createdAt = $createdAt;
    }

    /**
     * @param array{ID?: int|string, USER_ID?: int|string, CODE?: string,
     *              DISCOUNT_PERCENT?: int|string, CREATED_AT?: string} $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['ID'],
            (int)$row['USER_ID'],
            (string)$row['CODE'],
            (int)$row['DISCOUNT_PERCENT'],
            self::parseDate((string)$row['CREATED_AT'])
        );
    }

    public function id(): int
    {
        return $this->id;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    /** Normalized code, as stored in the database. */
    public function code(): string
    {
        return $this->code;
    }

    /** Human friendly spelling: A1B2C3D4 -> A1B2-C3D4. */
    public function displayCode(): string
    {
        return implode('-', str_split($this->code, 4));
    }

    public function discountPercent(): int
    {
        return $this->discountPercent;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** True when the code was issued earlier than the moment given. */
    public function isOlderThan(DateTimeInterface $moment): bool
    {
        return $this->createdAt < $moment;
    }

    private static function parseDate(string $value): DateTimeImmutable
    {
        // Columns are read back as "2026-11-28 19:04:05" (UTC, see the table
        // comment); a timezone suffix is accepted too.
        $normalized = str_replace(' ', 'T', substr($value, 0, 19));

        return new DateTimeImmutable($normalized . 'Z');
    }
}
