<?php

namespace Bitrix\Main;

/**
 * Harness replacement for the D7 loader. The standalone autoloader already knows
 * where the module lives, so including a module is a no-op that only has to keep
 * track of what was "installed".
 */
class Loader
{
    /** @var array<string, bool> */
    private static array $included = [];

    public static function includeModule(string $moduleId): bool
    {
        return self::$included[$moduleId] ??= true;
    }

    public static function configureClasses(): void
    {
    }
}
