<?php

namespace Bitrix\Main\Type;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Harness replacement for \Bitrix\Main\Type\DateTime — the object a datetime
 * column of the shipped ORM is written with and handed back as.
 *
 * Fidelity notes, all verified against the v25 kernel:
 *  - it is NOT a \DateTimeInterface (the real one extends Main\Type\Date and
 *    implements Stringable only), so code must not rely on PHP date typing;
 *  - __toString() answers in the culture format ("30.11.2025 13:53:20"), which
 *    is why a value of this class must never be cast to a string and re-parsed;
 *  - getTimestamp() is the only lossless way through it, and that is what the
 *    module uses.
 *
 * The kernel renders times in the time zone of the site; the harness keeps them
 * in UTC, so both worlds agree on instants, which is all DiscountProvider reads.
 */
class DateTime
{
    private DateTimeInterface $value;

    public function __construct(?string $time = null)
    {
        // A '@' timestamp is UTC, so format() below renders the UTC wall clock —
        // the convention of the harness columns (see DatabaseTestCase::insertCode).
        $this->value = new DateTimeImmutable($time ?? 'now');
    }

    /** Same factory as the kernel's: an instant, no time zone guessing. */
    public static function createFromTimestamp($timestamp): self
    {
        return new self('@' . (int)$timestamp);
    }

    public function getTimestamp(): int
    {
        return $this->value->getTimestamp();
    }

    public function format(string $format): string
    {
        return $this->value->format($format);
    }

    /** The culture format of the kernel, deliberately not ISO 8601. */
    public function __toString(): string
    {
        return $this->format('d.m.Y H:i:s');
    }
}
