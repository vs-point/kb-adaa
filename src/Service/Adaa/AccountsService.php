<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service\Adaa;

use VsPoint\KbAdaa\DTO\Account\Account;
use VsPoint\KbAdaa\Service\AbstractApiService;

/**
 * `/accounts` — list of accounts the authenticated KB client has authorised access to.
 *
 * Result `accountId` values are stable; KB recommends caching them rather than re-fetching the list every time.
 */
final class AccountsService extends AbstractApiService
{
    /**
     * @return Account[]
     */
    public function list(): array
    {
        return $this->doGetList('accounts', Account::class);
    }
}
