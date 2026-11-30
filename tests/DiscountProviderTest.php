<?php

namespace Tests;

use Acme\Discount\Service\DiscountProvider;
use Bitrix\Main\Config\Option;

/**
 * Business rules of the task: random 1..50 %, a unique code, the same code when
 * it was issued less than an hour ago, and "unavailable" for foreign or older
 * than three hours codes.
 */
final class DiscountProviderTest extends DatabaseTestCase
{
    private const ALICE = 11;
    private const BOB = 22;

    private DiscountProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = new DiscountProvider();
    }

    public function testIssuedPercentIsWithinRange(): void
    {
        for ($userId = 100; $userId < 130; $userId++) {
            $discount = $this->provider->issueForUser($userId);

            self::assertGreaterThanOrEqual(DiscountProvider::MIN_PERCENT, $discount->discountPercent());
            self::assertLessThanOrEqual(DiscountProvider::MAX_PERCENT, $discount->discountPercent());
        }
    }

    public function testIssuedCodeIsNormalizedAndDisplayable(): void
    {
        $discount = $this->provider->issueForUser(self::ALICE);

        self::assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', $discount->code());
        self::assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $discount->displayCode());
    }

    public function testRepeatedIssueInsideReuseWindowReturnsTheSameDiscount(): void
    {
        $first = $this->provider->issueForUser(self::ALICE);
        $second = $this->provider->issueForUser(self::ALICE);

        self::assertSame($first->id(), $second->id(), 'A repeated click must not issue a new row.');
        self::assertSame($first->code(), $second->code());
        self::assertSame($first->discountPercent(), $second->discountPercent());
    }

    public function testIssueAfterReuseWindowCreatesANewDiscount(): void
    {
        $oldId = $this->insertCode(self::ALICE, 'AAAAAAAA', 20, 3700); // issued an hour ago

        $issued = $this->provider->issueForUser(self::ALICE);

        self::assertNotSame('AAAAAAAA', $issued->code());
        self::assertGreaterThan($oldId, $issued->id(), 'A new row must be written.');
    }

    public function testTwoUsersNeverGetTheSameCode(): void
    {
        $codes = [];
        for ($userId = 300; $userId < 350; $userId++) {
            $codes[] = $this->provider->issueForUser($userId)->code();
        }

        self::assertCount(50, array_unique($codes));
    }

    public function testCheckAcceptsOwnFreshCode(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 120);

        $discount = $this->provider->check('AA11BB22', self::ALICE);

        self::assertNotNull($discount);
        self::assertSame(15, $discount->discountPercent());
    }

    public function testCheckIgnoresCaseAndSeparators(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 120);

        foreach (['aa11bb22', 'aa11-bb22', ' AA11 bb22 ', 'aA11_Bb22'] as $input) {
            self::assertNotNull($this->provider->check($input, self::ALICE), 'Failed for input: ' . $input);
        }
    }

    public function testCheckRejectsCodeOfAnotherUser(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 120);

        self::assertNull($this->provider->check('AA11BB22', self::BOB));
    }

    public function testCheckRejectsCodeOlderThanValidityWindow(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 10860); // 3 h + 1 min

        self::assertNull($this->provider->check('AA11BB22', self::ALICE));
    }

    public function testCheckAcceptsCodeJustInsideValidityWindow(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 10740); // 3 h - 1 min

        self::assertNotNull($this->provider->check('AA11BB22', self::ALICE));
    }

    public function testCheckRejectsUnknownAndEmptyCodes(): void
    {
        $this->insertCode(self::ALICE, 'AA11BB22', 15, 120);

        self::assertNull($this->provider->check('ZZ99YY88', self::ALICE));
        self::assertNull($this->provider->check('', self::ALICE));
        self::assertNull($this->provider->check('   ', self::ALICE));
    }

    public function testWindowsAreConfigurableByOptions(): void
    {
        Option::set(DiscountProvider::MODULE_ID, DiscountProvider::OPTION_REUSE_TTL, '60');
        Option::set(DiscountProvider::MODULE_ID, DiscountProvider::OPTION_VALIDITY_TTL, '60');

        $this->insertCode(self::ALICE, 'AAAAAAAA', 20, 120);

        self::assertNotSame('AAAAAAAA', $this->provider->issueForUser(self::ALICE)->code());
        self::assertNull($this->provider->check('AAAAAAAA', self::ALICE));
    }

    /**
     * The shipped ORM writes and reads datetime columns as objects of the
     * culture format, which used to shift or break the stored moment. An issued
     * discount must come back as exactly the same instant.
     */
    public function testIssuedDiscountKeepsItsInstantThroughTheOrm(): void
    {
        $issued = $this->provider->issueForUser(self::ALICE);

        $readBack = $this->provider->check($issued->code(), self::ALICE);

        self::assertNotNull($readBack, 'A freshly issued code must be accepted.');
        self::assertSame(
            $issued->createdAt()->getTimestamp(),
            $readBack->createdAt()->getTimestamp()
        );
    }

    public function testIssueRejectsAnonymousUserId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->provider->issueForUser(0);
    }
}
