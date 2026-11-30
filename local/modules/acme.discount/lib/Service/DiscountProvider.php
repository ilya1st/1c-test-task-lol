<?php

namespace Acme\Discount\Service;

use Acme\Discount\Entity\DiscountCodeTable;
use Acme\Discount\Model\DiscountCode;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Type\DateTime as BitrixDateTime;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Business rules of the "get your discount code" page.
 *
 *  - issueForUser(): a user gets a random 1..50 % discount with a unique code.
 *    While the previously issued code is younger than the reuse window (1 hour
 *    by default) it is returned again instead of generating a new one.
 *  - check(): a code is accepted only for its owner and only while it is
 *    younger than the validity window (3 hours by default); anything else —
 *    unknown code, foreign code, expired code — is reported as unavailable.
 */
final class DiscountProvider
{
    public const MODULE_ID = 'acme.discount';

    public const OPTION_REUSE_TTL = 'reuse_ttl';
    public const OPTION_VALIDITY_TTL = 'validity_ttl';

    public const MIN_PERCENT = 1;
    public const MAX_PERCENT = 50;

    /** Length of the generated code, characters (dashes are display-only). */
    private const CODE_LENGTH = 8;
    private const CODE_MAX_ATTEMPTS = 10;
    // No I, O, 0, 1: the code is read aloud and typed by hand.
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function issueForUser(int $userId): DiscountCode
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('User id must be a positive integer.');
        }

        $active = $this->findRecentByUser($userId, $this->reuseTtl());
        if ($active !== null) {
            return $active;
        }

        return $this->create($userId);
    }

    /**
     * @return DiscountCode|null null means "Скидка недоступна": the code is
     * unknown, belongs to another user or was issued too long ago.
     */
    public function check(string $code, int $userId): ?DiscountCode
    {
        $normalized = self::normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        $row = DiscountCodeTable::getList([
            'filter' => ['CODE' => $normalized],
            'limit' => 1,
        ])->fetch();

        if (!$row) {
            return null;
        }

        $discount = DiscountCode::fromRow($row);

        if ($discount->userId() !== $userId) {
            return null;
        }

        return $discount->isOlderThan($this->momentInThePast($this->validityTtl())) ? null : $discount;
    }

    public function reuseTtl(): int
    {
        return max(1, (int)Option::get(self::MODULE_ID, self::OPTION_REUSE_TTL, 3600));
    }

    public function validityTtl(): int
    {
        return max(1, (int)Option::get(self::MODULE_ID, self::OPTION_VALIDITY_TTL, 10800));
    }

    /** Codes are compared case-insensitively and separators are ignored. */
    public static function normalizeCode(string $code): string
    {
        return (string)preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($code)));
    }

    private function findRecentByUser(int $userId, int $ttlSeconds): ?DiscountCode
    {
        $row = DiscountCodeTable::getList([
            'filter' => [
                'USER_ID' => $userId,
                // A string here would be parsed by the ORM in the site culture
                // format and silently match every row — see databaseMoment().
                '>=CREATED_AT' => self::databaseMoment($this->momentInThePast($ttlSeconds)),
            ],
            'order' => ['CREATED_AT' => 'DESC', 'ID' => 'DESC'],
            'limit' => 1,
        ])->fetch();

        return $row ? DiscountCode::fromRow($row) : null;
    }

    private function create(int $userId): DiscountCode
    {
        for ($attempt = 0; $attempt < self::CODE_MAX_ATTEMPTS; $attempt++) {
            $code = $this->generateCode();
            $percent = random_int(self::MIN_PERCENT, self::MAX_PERCENT);
            // Written explicitly instead of relying on the column default: the
            // object returned to the caller then carries the same instant.
            $createdAt = new DateTimeImmutable('@' . time());

            $result = DiscountCodeTable::add([
                'USER_ID' => $userId,
                'CODE' => $code,
                'DISCOUNT_PERCENT' => $percent,
                'CREATED_AT' => self::databaseMoment($createdAt),
            ]);

            if ($result->isSuccess()) {
                return new DiscountCode(
                    (int)$result->getId(),
                    $userId,
                    $code,
                    $percent,
                    $createdAt
                );
            }
            // A failed insert means the random code already existed (unique
            // index): the ORM returns an error Result instead of throwing.
        }

        throw new \RuntimeException(sprintf(
            'Unable to generate a unique discount code in %d attempts.',
            self::CODE_MAX_ATTEMPTS
        ));
    }

    private function generateCode(): string
    {
        $alphabet = self::CODE_ALPHABET;
        $max = strlen($alphabet) - 1;

        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }

    private function momentInThePast(int $seconds): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . (time() - $seconds));
    }

    /**
     * An instant in the form the ORM accepts.
     *
     * A datetime column is written and filtered through Bitrix\Main\Type\DateTime
     * instead of a string: the shipped ORM parses strings in the culture format of
     * the site ("30.11.2025 13:53:20" on a Russian installation), so an ISO value
     * either dies in the validation of add() or matches every row of a filter. An
     * object carries the instant itself, which also makes the windows independent
     * of the site time zone.
     */
    private static function databaseMoment(DateTimeImmutable $moment): BitrixDateTime
    {
        return BitrixDateTime::createFromTimestamp($moment->getTimestamp());
    }
}
