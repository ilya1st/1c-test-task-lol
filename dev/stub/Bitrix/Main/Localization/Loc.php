<?php

namespace Bitrix\Main\Localization;

/**
 * Harness replacement for \Bitrix\Loc. loadMessages() walks the ancestors of the
 * calling file looking for lang/<siteId>/<relative path>, which is how the real
 * loader finds component template dictionaries.
 */
class Loc
{
    /** @var array<string, string> */
    private static array $messages = [];

    /** @var array<string, true> */
    private static array $loaded = [];

    public static function getCurrentLanguage(): string
    {
        return 'ru';
    }

    public static function loadMessages(string $file, mixed $siteId = false): bool
    {
        $language = ($siteId === false || is_string($siteId)) ? self::getCurrentLanguage() : (string)$siteId;
        $file = str_replace('\\', '/', $file);

        if (isset(self::$loaded[$file . '|' . $language])) {
            return true;
        }

        self::$loaded[$file . '|' . $language] = true;

        // Walk up the directory tree: Bitrix keeps a dictionary either next to
        // the file (templates/.default/lang/ru/template.php) or at the root of
        // the component/module (lang/ru/templates/.default/template.php).
        $relative = basename($file);
        $directory = dirname($file);

        while ($directory !== '/' && $directory !== '.' && $directory !== '') {
            $candidate = $directory . '/lang/' . $language . '/' . $relative;

            if (is_file($candidate)) {
                unset($GLOBALS['MESS']);
                /** @var array<string, string> $messages */
                $messages = include $candidate;
                if (is_array($messages)) {
                    self::$messages += $messages;
                } elseif (isset($GLOBALS['MESS']) && is_array($GLOBALS['MESS'])) {
                    self::$messages += $GLOBALS['MESS'];
                }

                return true;
            }

            $relative = basename($directory) . '/' . $relative;
            $directory = dirname($directory);
        }

        return false;
    }

    public static function getMessage(string $code, array $replace = [], ?string $file = null): string
    {
        if ($file !== null) {
            self::loadMessages($file);
        }

        $message = self::$messages[$code] ?? $GLOBALS['MESS'][$code] ?? '';

        foreach ($replace as $search => $value) {
            $message = str_replace((string)$search, (string)$value, $message);
        }

        return $message;
    }
}
