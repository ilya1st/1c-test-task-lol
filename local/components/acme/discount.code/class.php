<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Acme\Discount\CurrentUser;
use Acme\Discount\Service\DiscountProvider;

/**
 * Page of the unique discount code.
 *
 * The component itself only renders the form and, when JavaScript is off (or
 * the Engine service is unreachable), handles the plain POST fallback of both
 * buttons. With JavaScript on the same DiscountProvider is called through
 * Acme\Discount\Controller\DiscountController — one set of business rules for
 * both paths.
 */
class AcmeDiscountCodeComponent extends CBitrixComponent
{
    public const ACTION_ISSUE = 'get';
    public const ACTION_CHECK = 'check';

    private ?DiscountProvider $provider = null;

    public function onPrepareComponentParams($arParams): array
    {
        $arParams = is_array($arParams) ? $arParams : [];

        return [
            'ENDPOINT' => trim((string)($arParams['ENDPOINT'] ?? ''))
                ?: '/bitrix/services/acme/discount/discount.php',
            'CODE_FIELD' => trim((string)($arParams['CODE_FIELD_NAME'] ?? ''))
                ?: 'acme_discount_code',
            // Plain method names: the module's service entry dispatches straight
            // onto the controller (see local/modules/acme.discount/services).
            'ACTION_GET' => trim((string)($arParams['ACTION_GET'] ?? '')) ?: 'getCode',
            'ACTION_CHECK' => trim((string)($arParams['ACTION_CHECK'] ?? '')) ?: 'checkCode',
        ];
    }

    public function executeComponent(): void
    {
        global $APPLICATION;

        // The kernel autoloads a module's classes only after includeModule();
        // the standalone harness treats it as a no-op. A literal id is used on
        // purpose: DiscountProvider::MODULE_ID would need that class loaded.
        if (!\Bitrix\Main\Loader::includeModule('acme.discount')) {
            $APPLICATION->ThrowException('Модуль acme.discount не установлен.');

            return;
        }

        if (!CurrentUser::isAuthorized()) {
            // Standard Bitrix behaviour: send the visitor to the login form and
            // bring him back to this page.
            $APPLICATION->AuthForm($_SERVER['REQUEST_URI'] ?? '/');

            return;
        }

        $this->arResult = [
            'ENDPOINT' => $this->arParams['ENDPOINT'],
            'CODE_FIELD' => $this->arParams['CODE_FIELD'],
            'ACTION_GET' => $this->arParams['ACTION_GET'],
            'ACTION_CHECK' => $this->arParams['ACTION_CHECK'],
            'REUSE_HOURS' => $this->hours($this->provider()->reuseTtl()),
            'VALIDITY_HOURS' => $this->hours($this->provider()->validityTtl()),
            'RESULT' => $this->handlePostFallback(),
        ];

        $this->includeComponentTemplate();
    }

    /**
     * No-JS path: both forms post to the same page. Returns the block the
     * template has to render, or null when nothing was submitted.
     */
    private function handlePostFallback(): ?array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return null;
        }

        $action = (string)($_POST['acme_discount_action'] ?? '');
        if ($action !== self::ACTION_ISSUE && $action !== self::ACTION_CHECK) {
            return null;
        }

        // The AJAX path is protected by the Engine's CSRF filter, so the fallback
        // form has to carry and validate the token itself.
        if (!$this->isSessionValid()) {
            return ['kind' => $action, 'error' => true];
        }

        $userId = CurrentUser::id();

        if ($action === self::ACTION_ISSUE) {
            $discount = $this->provider()->issueForUser($userId);

            return [
                'kind' => self::ACTION_ISSUE,
                'code' => $discount->displayCode(),
                'percent' => $discount->discountPercent(),
            ];
        }

        $discount = $this->provider()->check(
            (string)($_POST[$this->arParams['CODE_FIELD']] ?? ''),
            $userId
        );

        return [
            'kind' => self::ACTION_CHECK,
            'available' => $discount !== null,
            'percent' => $discount?->discountPercent(),
        ];
    }

    private function isSessionValid(): bool
    {
        return !function_exists('bitrix_sessid')
            || (string)($_POST['sessid'] ?? '') === bitrix_sessid();
    }

    private function provider(): DiscountProvider
    {
        return $this->provider ??= new DiscountProvider();
    }

    private function hours(int $seconds): int
    {
        return max(1, (int)round($seconds / 3600));
    }
}
