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

    /**
     * Mirrors the kernel signature __construct(?HttpRequest $request = null);
     * left untyped so the harness may pass nothing or a plain parameter array.
     */
    public function __construct($request = null)
    {
        $this->requestParams = is_array($request) ? $request : [];
    }
}
