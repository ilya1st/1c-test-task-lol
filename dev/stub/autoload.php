<?php

/**
 * Autoloader of the standalone harness. In a Bitrix installation the D7 loader
 * does the same job: Acme\Discount\* is resolved from the module's lib/, and the
 * Bitrix\* classes below are simply the real ones.
 */

$documentRoot = dirname(__DIR__, 2);

/** Classes that do not follow PSR-4 (Bitrix root namespace). */
$rootClasses = [
    'CUser' => __DIR__ . '/CUser.php',
    'CMain' => __DIR__ . '/CMain.php',
    'CBitrixComponent' => __DIR__ . '/CBitrixComponent.php',
];

spl_autoload_register(static function (string $class) use ($documentRoot, $rootClasses): void {
    if (isset($rootClasses[$class]) && is_file($rootClasses[$class])) {
        require_once $rootClasses[$class];

        return;
    }

    static $prefixes = [
        'Acme\\Discount\\' => '/local/modules/acme.discount/lib/',
        'Bitrix\\' => '/dev/stub/Bitrix/',
        'Tests\\' => '/tests/',
    ];

    foreach ($prefixes as $prefix => $relativeDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $path = $documentRoot . $relativeDir
            . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

        if (is_file($path)) {
            require_once $path;

            return;
        }
    }
});
