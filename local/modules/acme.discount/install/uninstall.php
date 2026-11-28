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
    public string $MODULE_ID = 'acme.discount';

    public function UnInstall(): bool
    {
        $this->UnInstallDB();

        \Bitrix\Main\Config\Option::delete($this->MODULE_ID);

        UnRegisterModule($this->MODULE_ID);

        return true;
    }

    public function UnInstallDB(): bool
    {
        try {
            Application::getConnection()->query('DROP TABLE IF EXISTS ' . DiscountCodeTable::TABLE_NAME);
        } catch (Throwable $e) {
            return false;
        }

        return true;
    }
}
