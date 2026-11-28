<?php

namespace Tests;

use Acme\Discount\Controller\DiscountController;
use CUser;
use RuntimeException;

/**
 * The JSON endpoint has to answer with the same rules as the service layer and
 * refuse anonymous requests.
 */
final class DiscountControllerTest extends DatabaseTestCase
{
    private const ALICE = 11;

    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['USER'] = new CUser(['ID' => self::ALICE, 'LOGIN' => 'alice']);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['USER']);

        parent::tearDown();
    }

    public function testGetCodeReturnsPercentAndDisplayableCode(): void
    {
        $data = (new DiscountController())->getCodeAction();

        self::assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $data['code']);
        self::assertIsInt($data['percent']);
        self::assertArrayHasKey('createdAt', $data);
    }

    public function testGetCodeIsIdempotentInsideReuseWindow(): void
    {
        $controller = new DiscountController();

        self::assertSame($controller->getCodeAction()['code'], $controller->getCodeAction()['code']);
    }

    public function testCheckCodeReportsAvailability(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 120);
        $controller = new DiscountController();

        self::assertSame(
            ['available' => true, 'percent' => 15],
            $controller->checkCodeAction('aa11-bb22')
        );

        self::assertSame(['available' => false], $controller->checkCodeAction('NOPE1234'));
    }

    public function testActionsRequireAnAuthorizedUser(): void
    {
        $GLOBALS['USER'] = new CUser(null);

        $this->expectException(RuntimeException::class);

        (new DiscountController())->getCodeAction();
    }
}
