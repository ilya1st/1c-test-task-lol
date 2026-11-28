<?php

namespace Bitrix\Main\Config;

/**
 * Harness replacement for b_option. Values set at runtime live in memory, the
 * module's default_option.php supplies the defaults — same precedence as in
 * Bitrix, which is what makes the time windows testable.
 */
class Option
{
    /** @var array<string, array<string, string>> */
    private static array $values = [];

    public static function get(string $moduleId, string $name, mixed $default = ''): mixed
    {
        if (isset(self::$values[$moduleId][$name])) {
            return self::$values[$moduleId][$name];
        }

        $defaults = self::defaultOptions($moduleId);

        return $defaults[$name] ?? $default;
    }

    public static function set(string $moduleId, string $name, mixed $value): void
    {
        self::$values[$moduleId][$name] = (string)$value;
    }

    public static function delete(string $moduleId, array $filter = []): void
    {
        if ($filter === []) {
            unset(self::$values[$moduleId]);

            return;
        }

        foreach ($filter as $name) {
            unset(self::$values[$moduleId][$name]);
        }
    }

    private static function defaultOptions(string $moduleId): array
    {
        $file = defined('ACME_DOC_ROOT')
            ? ACME_DOC_ROOT . '/local/modules/' . $moduleId . '/default_option.php'
            : '';

        return $file !== '' && is_file($file) ? require $file : [];
    }
}
