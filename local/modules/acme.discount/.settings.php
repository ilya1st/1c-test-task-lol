<?php

/**
 * D7 module configuration (Bitrix\Main\Config\Configuration). The Engine
 * Resolver reads controllers.defaultNamespace to map action names such as
 * "acme:discount.discount.getCode" onto our controller class.
 */

return [
    'controllers' => [
        'defaultNamespace' => 'Acme\Discount\Controller',
    ],
];
