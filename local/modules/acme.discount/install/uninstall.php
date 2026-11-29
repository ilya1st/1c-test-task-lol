<?php

use Acme\Discount\Entity\DiscountCodeTable;
use Bitrix\Main\Application;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Module uninstaller: drops the table and removes the module options.
 */
class acme_discount_uninstall extends CModule
{
    // $MODULE_ID is inherited untyped from CModule (see install/index.php).
    public function __construct()
    {
        $this->MODULE_ID = 'acme.discount';
    }

    public function UnInstall(): bool
    {
        if (!$this->UnInstallDB()) {
            return false;
        }

        DeleteDirFiles(
            __DIR__ . '/services',
            $_SERVER['DOCUMENT_ROOT'] . '/bitrix/services'
        );

        \Bitrix\Main\Config\Option::delete($this->MODULE_ID);

        UnRegisterModule($this->MODULE_ID);

        return true;
    }

    public function UnInstallDB(): bool
    {
        // Same reason as in the installer: the class map of this request may not
        // know the module yet (CLI right after install), so require explicitly.
        require_once __DIR__ . '/../lib/Entity/DiscountCodeTable.php';

        try {
            Application::getConnection()->query('DROP TABLE IF EXISTS ' . DiscountCodeTable::TABLE_NAME);
        } catch (Throwable $e) {
            return false;
        }

        return true;
    }
}
