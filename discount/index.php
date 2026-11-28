<?php

/**
 * Page with the discount code form.
 *
 * In a Bitrix installation local/bootstrap.php pulls in the standard prolog and
 * this file can be used as a page template as is (or replaced by a visual-editor
 * page that just calls the component).
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/bootstrap.php';

/** @var CMain $APPLICATION */
$APPLICATION->SetTitle('Скидка по уникальному коду');

$APPLICATION->IncludeComponent(
    'acme:discount.code',
    '.default',
    [
        // URL of the D7 Engine service; change it here if the services routing
        // of your installation differs.
        'ENDPOINT' => '/bitrix/services/acme/discount/discount.php',
        'CODE_FIELD_NAME' => 'acme_discount_code',
    ]
);
