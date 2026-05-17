<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Integration;

use VsPoint\KbAdaa\DTO\Balance\Balance;

final class BalancesTest extends AbstractIntegrationTest
{
    public function testListReturnsBalances(): void
    {
        $balances = $this->client->balances->list($this->accountId);

        self::assertNotEmpty($balances);
        self::assertContainsOnlyInstancesOf(Balance::class, $balances);
    }

    public function testBalanceHasAmountWithCurrency(): void
    {
        $balances = $this->client->balances->list($this->accountId);
        $balance = $balances[0];

        self::assertNotNull($balance->amount);
        self::assertNotNull($balance->amount->currency);
    }
}
