<?php

namespace Acme\Discount\Entity;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

/**
 * Storage of the issued discount codes: one row per issued code.
 *
 * CREATED_AT is an instant, never a wall clock: DiscountProvider hands the ORM
 * Bitrix\Main\Type\DateTime objects and reads timestamps back, so the "1 hour" /
 * "3 hours" windows do not depend on the time zone of the site or of the DB
 * server (the kernel stores the local time of the site it was written on).
 *
 * DataManager is extended on purpose: Bitrix <= 24 DataTable extends it as
 * well, while the v25 distribution dropped DataTable entirely (even
 * Sale\OrderTable now descends from DataManager), so this base class works on
 * both kernels.
 */
class DiscountCodeTable extends DataManager
{
    public const TABLE_NAME = 'acme_discount_code';

    public static function getTableName(): string
    {
        return self::TABLE_NAME;
    }

    /**
     * CODE is stored normalized: uppercase A-Z0-9 without separators, dashes
     * are added on display only. This makes the check form tolerant to
     * "a1b2-c3d4", "a1b2c3d4", "A1B2 C3D4" and to the wrong case.
     */
    public static function getMap(): array
    {
        return [
            new IntegerField('ID', ['primary' => true, 'readonly' => true]),
            // b_user.ID inside a Bitrix installation; a plain int in the standalone demo.
            new IntegerField('USER_ID', ['required' => true, 'nullable' => false]),
            new StringField('CODE', ['required' => true, 'nullable' => false, 'size' => 32]),
            new IntegerField('DISCOUNT_PERCENT', ['required' => true, 'nullable' => false]),
            // No 'default_value' here on purpose: the shipped ORM applies field
            // defaults in Entity::createObject() before the values of add() are
            // set, and DatetimeField::cast() reads a PHP default as a date — so
            // 'CURRENT_TIMESTAMP' as an attribute dies with "Incorrect
            // date/time". The column still gets DEFAULT CURRENT_TIMESTAMP:
            // SchemaGenerator emits it for every datetime column. DiscountProvider
            // writes the timestamp explicitly, so the DDL default is only a
            // safety net for rows inserted by hand.
            new DatetimeField('CREATED_AT', ['required' => true, 'nullable' => false]),
        ];
    }

    /**
     * Indexes of the table. Declared next to the map so the whole structure
     * lives in one place; SchemaGenerator turns them into engine-specific DDL,
     * both for the Bitrix installer and for bin/migrate.php.
     */
    public static function getIndexes(): array
    {
        return [
            // A code is globally unique and is always looked up by its value.
            [
                'name' => 'ux_acme_discount_code',
                'columns' => ['CODE'],
                'unique' => true,
            ],
            // findRecentByUser(): USER_ID equality + CREATED_AT range/order.
            [
                'name' => 'ix_acme_discount_user_created',
                'columns' => ['USER_ID', 'CREATED_AT'],
            ],
        ];
    }
}
