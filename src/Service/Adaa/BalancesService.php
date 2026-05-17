<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service\Adaa;

use VsPoint\KbAdaa\DTO\Balance\Balance;
use VsPoint\KbAdaa\Service\AbstractApiService;

/**
 * `/accounts/{accountId}/balances` — current account balances (both accounting and available).
 */
final class BalancesService extends AbstractApiService
{
    /**
     * @return Balance[]
     */
    public function list(string $accountId): array
    {
        return $this->doGetList(sprintf('accounts/%s/balances', rawurlencode($accountId)), Balance::class);
    }
}
