<?php

namespace Acme\Discount;

use CUser;

/**
 * Single place that answers "whose request is this?".
 *
 * Both entry points (the component and the Engine controller) are served with a
 * session, so \CUser is already restored from it. Keeping the lookup here means
 * the rest of the module never touches globals.
 */
final class CurrentUser
{
    public static function id(): int
    {
        global $USER;

        return ($USER instanceof CUser && $USER->isAuthorized()) ? (int)$USER->GetID() : 0;
    }

    public static function isAuthorized(): bool
    {
        return self::id() > 0;
    }
}
