<?php

use Acme\Discount\Entity\DiscountCodeTable;
use Acme\Discount\Entity\SchemaGenerator;
use Bitrix\Main\Application;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Module installer: creates acme_discount_code. The DDL is generated from the
 * ORM map by SchemaGenerator, which is the same path bin/migrate.php uses in
 * the standalone demo — one definition of the structure for both worlds.
 */
class acme_discount_install extends CModule
{
    // MODULE_ID / _NAME / _DESCRIPTION / _VERSION(_DATE) are inherited from
    // CModule as untyped ("var") properties: re-declaring them with a type is a
    // fatal error in PHP 8, so they are only assigned in the constructor.

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct()
    {
        include __DIR__ . '/version.php';

        $this->MODULE_ID = 'acme.discount';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = 'Скидки по уникальному коду';
        $this->MODULE_DESCRIPTION = 'Страница получения уникального кода скидки';
    }

    public function Install(): bool
    {
        // Register before creating the table: D7 autoloads lib/ only for modules
        // that are already known to the kernel.
        RegisterModule($this->MODULE_ID);

        $this->InstallDB();

        // Engine service entry points live in the docroot (kernel convention,
        // see bitrix/modules/sale/install/index.php).
        CopyDirFiles(
            __DIR__ . '/services',
            $_SERVER['DOCUMENT_ROOT'] . '/bitrix/services',
            true,
            true
        );

        return empty($this->errors);
    }

    public function InstallDB(): bool
    {
        // The class map of this request was built before the module got
        // registered, so pull the two classes in explicitly.
        require_once __DIR__ . '/../lib/Entity/DiscountCodeTable.php';
        require_once __DIR__ . '/../lib/Entity/SchemaGenerator.php';

        $connection = Application::getConnection();
        $engine = self::detectEngine($connection);

        foreach (SchemaGenerator::createStatements(DiscountCodeTable::class, $engine) as $sql) {
            try {
                $connection->query($sql);
            } catch (Throwable $e) {
                // A duplicate table/index only means the structure is already
                // there; it is reported but does not abort the installation.
                $this->errors[] = $sql . ' — ' . $e->getMessage();
            }
        }

        return empty($this->errors);
    }

    /**
     * SqlEngine names differ between Bitrix branches, while the connection class
     * name reliably contains "postgres" for PostgreSQL installations.
     */
    public static function detectEngine(mixed $connection): string
    {
        return str_contains(strtolower(get_class($connection)), 'postgres')
            ? SchemaGenerator::ENGINE_POSTGRESQL
            : SchemaGenerator::ENGINE_MYSQL;
    }
}
