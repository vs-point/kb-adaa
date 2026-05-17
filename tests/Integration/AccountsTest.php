<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Integration;

use VsPoint\KbAdaa\DTO\Account\Account;

final class AccountsTest extends AbstractIntegrationTest
{
    public function testListReturnsAccounts(): void
    {
        $accounts = $this->client->accounts->list();

        self::assertNotEmpty($accounts);
        self::assertContainsOnlyInstancesOf(Account::class, $accounts);
    }

    public function testAccountHasIbanAndCurrency(): void
    {
        $accounts = $this->client->accounts->list();
        $account = $accounts[0];

        self::assertNotNull($account->iban);
        self::assertMatchesRegularExpression('/^[A-Z]{2}\d{2}/', $account->iban);
        self::assertNotNull($account->currency);
    }
}
