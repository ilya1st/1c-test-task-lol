<?php

/**
 * Harness replacement for \CBitrixComponent: parameters, result and the template
 * include. The real class additionally handles caching, check permissions and the
 * composite cache — none of which this component uses.
 */
class CBitrixComponent
{
    /** @var array<string, mixed> */
    public array $arResult = [];

    /** @var array<string, mixed>|mixed */
    public mixed $arParams = [];

    private string $componentPath = '';
    private string $templateName = '.default';

    public function __construct(?CBitrixComponent $component = null)
    {
    }

    public function setComponentPath(string $path): void
    {
        $this->componentPath = $path;
    }

    public function getComponentPath(): string
    {
        return $this->componentPath;
    }

    public function setTemplate(string $templateName): void
    {
        $this->templateName = $templateName;
    }

    public function onPrepareComponentParams($arParams)
    {
        return $arParams;
    }

    public function executeComponent(): void
    {
        $this->includeComponentTemplate();
    }

    public function includeComponentTemplate(string $templateName = ''): bool
    {
        $file = $this->componentPath . '/templates/'
            . ($templateName !== '' ? $templateName : $this->templateName) . '/template.php';

        if (!is_file($file)) {
            throw new RuntimeException('Component template not found: ' . $file);
        }

        // The real engine includes the template with $arResult/$arParams in scope
        // and $this pointing at the component.
        $render = function () use ($file): void {
            $arResult = $this->arResult;
            $arParams = $this->arParams;

            include $file;
        };

        $render();

        return true;
    }
}
