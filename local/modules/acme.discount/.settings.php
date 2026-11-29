<?php

/**
 * D7 module configuration (Bitrix\Main\Config\Configuration). The Engine
 * Resolver reads controllers.defaultNamespace to map action names such as
 * "acme:discount.discount.getCode" onto our controller class.
 *
 * Configuration::get() unwraps a ["value" => ..., "readonly" => ...] envelope,
 * so the file must wrap each top-level key accordingly (same shape as the
 * generated /bitrix/.settings.php).
 */

return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => 'Acme\Discount\Controller',
        ],
        'readonly' => false,
    ],
];
