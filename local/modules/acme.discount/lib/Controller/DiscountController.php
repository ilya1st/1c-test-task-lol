<?php

namespace Acme\Discount\Controller;

use Acme\Discount\CurrentUser;
use Acme\Discount\Service\DiscountProvider;
use Bitrix\Main\Engine\Controller;
use RuntimeException;

/**
 * JSON endpoint of the discount page, D7 Engine controller.
 *
 * Under Bitrix it is served at /bitrix/services/acme/discount/discount.php;
 * the standalone demo routes the same path through dev/service.php. The URL can
 * always be overridden with the ENDPOINT parameter of the component.
 *
 * Actions answer with plain arrays: Engine serializes them to JSON, and any
 * thrown exception becomes {"status":"error","errors":[...]}.
 */
class DiscountController extends Controller
{
    private DiscountProvider $provider;

    public function __construct(?\Bitrix\Main\HttpRequest $request = null)
    {
        parent::__construct($request);

        $this->provider = new DiscountProvider();
    }

    /**
     * POST ?action=getCode — issue a code or return the one issued less than
     * the reuse window ago.
     */
    public function getCodeAction(): array
    {
        $discount = $this->provider->issueForUser($this->authorizedUserId());

        return [
            'code' => $discount->displayCode(),
            'percent' => $discount->discountPercent(),
            'createdAt' => $discount->createdAt()->format('c'),
        ];
    }

    /**
     * POST ?action=checkCode&code=A1B2-C3D4 — validate a code the visitor typed.
     */
    public function checkCodeAction(string $code = ''): array
    {
        $discount = $this->provider->check($code, $this->authorizedUserId());

        if ($discount === null) {
            return ['available' => false];
        }

        return [
            'available' => true,
            'percent' => $discount->discountPercent(),
        ];
    }

    private function authorizedUserId(): int
    {
        $userId = CurrentUser::id();

        if ($userId <= 0) {
            throw new RuntimeException('Требуется авторизация.');
        }

        return $userId;
    }
}
