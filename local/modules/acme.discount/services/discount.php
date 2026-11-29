<?php

/**
 * Engine entry point for /bitrix/services/acme/discount/discount.php.
 *
 * The kernel ships such physical wrappers per module (see
 * bitrix/modules/sale/install/services); the module installer copies this file
 * into place. Dispatch goes through HttpApplication::runController() with a
 * ready controller object: routing by action name would require the Engine
 * Resolver, which lowercases PSR-4 class names — autoload of the lowercase
 * form then fails on case-sensitive filesystems.
 */

define('NOT_CHECK_FILE_PERMISSIONS', true);
define('NO_KEEP_STATISTIC', 'Y');
define('STOP_STATISTICS', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Acme\Discount\Controller\DiscountController;
use Bitrix\Main\Application;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\Controller as EngineController;
use Bitrix\Main\Engine\CurrentUser as EngineUser;
use Bitrix\Main\Loader;

if (!Loader::includeModule('acme.discount')) {
    echo json_encode(['status' => 'error', 'data' => null, 'errors' => [
        ['message' => 'Module acme.discount is not installed'],
    ]]);

    return;
}

$action = isset($_REQUEST['action']) ? (string) $_REQUEST['action'] : '';
if ($action === '') {
    $action = null;
} elseif (strrpos($action, '.') !== false) {
    // Tolerate Engine-qualified names ("acme:discount...getCode").
    $action = substr($action, strrpos($action, '.') + 1);
}

$controller = new DiscountController(Context::getCurrent()->getRequest());
$controller->setScope(EngineController::SCOPE_AJAX);
$controller->setCurrentUser(EngineUser::get());

Application::getInstance()->runController($controller, $action);
