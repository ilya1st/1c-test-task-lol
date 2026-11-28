<?php

/**
 * Harness replacement for \CMain: enough of $APPLICATION to run a page — title,
 * component call and the "send to login" redirect.
 */
class CMain
{
    private string $title = '';

    public function SetTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * Resolves "acme:discount.code" to local/components/acme/discount.code and
     * runs its class.php, like CMain::IncludeComponent().
     */
    public function IncludeComponent(string $componentName, string $template = '', array $params = []): void
    {
        [$vendor, $name] = explode(':', $componentName, 2);
        $componentPath = rtrim(ACME_DOC_ROOT . '/local/components/' . $vendor . '/' . $name, '/');

        $classFile = $componentPath . '/class.php';
        if (!is_file($classFile)) {
            throw new RuntimeException('Component class not found: ' . $classFile);
        }

        $before = get_declared_classes();
        require_once $classFile;
        $declared = array_values(array_diff(get_declared_classes(), $before));

        $className = null;
        foreach ($declared as $candidate) {
            if (is_subclass_of($candidate, CBitrixComponent::class)) {
                $className = $candidate;
            }
        }

        if ($className === null) {
            // The class was already loaded by an earlier call.
            foreach (get_declared_classes() as $candidate) {
                if (is_subclass_of($candidate, CBitrixComponent::class)) {
                    $className = $candidate;
                }
            }
        }

        if ($className === null) {
            throw new RuntimeException('No CBitrixComponent subclass in ' . $classFile);
        }

        /** @var CBitrixComponent $component */
        $component = new $className();
        $component->setComponentPath($componentPath);
        $component->setTemplate($template !== '' ? $template : '.default');
        $component->arParams = $component->onPrepareComponentParams($params);
        $component->executeComponent();
    }

    /**
     * In Bitrix this renders the authorization form. Here it sends the visitor to
     * the demo login, which plays the same role and returns him back.
     */
    public function AuthForm(string $url = '', mixed $err = false): void
    {
        $GLOBALS['ACME_AUTH_FORM_URL'] = $url;

        if (PHP_SAPI === 'cli' || headers_sent()) {
            echo '<p>Требуется авторизация.</p>';

            return;
        }

        header('Location: /demo/login.php?BACK_URL=' . urlencode($url !== '' ? $url : '/'), true, 302);
        exit;
    }
}
