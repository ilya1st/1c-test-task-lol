<?php

/**
 * Engine entry point for /bitrix/services/acme/discount/discount.php.
 *
 * The kernel ships such physical wrappers per module (see
 * bitrix/services/main/ajax.php); the module installer copies this file into
 * place, and the URL maps to Acme\Discount\Controller\DiscountController.
 */

define('NOT_CHECK_FILE_PERMISSIONS', true);
define('NO_KEEP_STATISTIC', 'Y');
define('STOP_STATISTICS', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!\Bitrix\Main\Loader::includeModule('acme.discount')) {
    echo json_encode(['error' => 'Module acme.discount is not installed']);

    return;
}

\Bitrix\Main\Application::getInstance()->run();
