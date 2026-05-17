<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service\Adaa;

use VsPoint\KbAdaa\DTO\Transaction\TransactionListResponse;
use VsPoint\KbAdaa\DTO\Transaction\TransactionQuery;
use VsPoint\KbAdaa\Service\AbstractApiService;

/**
 * `/accounts/{accountId}/transactions` — paged transaction history.
 *
 * Throughput note (KB-enforced):
 * - 1 full download per hour. Exceeding this returns `429 REQUEST_IS_THROTTLED`;
 *   subscribe via {@see EventSubscriptionsService} to be notified of new data instead of polling.
 * - When paging, the next page request must arrive **within 10 seconds** of the previous response.
 */
final class TransactionsService extends AbstractApiService
{
    public function list(string $accountId, ?TransactionQuery $query = null): TransactionListResponse
    {
        return $this->doGet(
            sprintf('accounts/%s/transactions', rawurlencode($accountId)),
            TransactionListResponse::class,
            $query?->toArray() ?? [],
        );
    }
}
