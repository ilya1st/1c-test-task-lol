<?php

/**
 * local/bootstrap.php — entry point shared by the page, the component and the
 * service endpoint.
 *
 * In a real installation it is just the standard prolog. The standalone demo has
 * no /bitrix directory, so the same file falls back to the development harness
 * in dev/, which emulates the handful of D7 classes the module relies on.
 */

if (defined('B_PROLOG_INCLUDED') && B_PROLOG_INCLUDED === true) {
    return;
}

$documentRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__, 2)), '/');

if (is_dir($documentRoot . '/bitrix')) {
    define('B_PROLOG_INCLUDED', true);
    define('B_PROLOG_PERFORMANCE', false);
    require_once $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

    return;
}

require_once $documentRoot . '/dev/bootstrap.php';
