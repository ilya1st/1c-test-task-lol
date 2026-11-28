<?php

namespace Bitrix\Main\Engine;

/**
 * Harness replacement for the D7 Engine controller base class: only the
 * constructor signature has to match, because dev/service.php plays the role of
 * /bitrix/services/... and dispatches the actions itself.
 */
abstract class Controller
{
    /** @var array<string, mixed> */
    protected array $requestParams = [];

    public function __construct(array $params = [])
    {
        $this->requestParams = $params;
    }
}
