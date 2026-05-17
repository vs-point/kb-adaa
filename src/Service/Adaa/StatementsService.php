<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service\Adaa;

use VsPoint\KbAdaa\DTO\Statement\Statement;
use VsPoint\KbAdaa\DTO\Statement\StatementListQuery;
use VsPoint\KbAdaa\Service\AbstractApiService;

/**
 * `/accounts/{accountId}/statements` — metadata listing and raw PDF download of monthly statements.
 */
final class StatementsService extends AbstractApiService
{
    /**
     * @return Statement[]
     */
    public function list(string $accountId, StatementListQuery $query): array
    {
        return $this->doGetList(
            sprintf('accounts/%s/statements', rawurlencode($accountId)),
            Statement::class,
            $query->toArray(),
        );
    }

    /**
     * Returns the raw PDF bytes of the requested statement.
     */
    public function download(string $accountId, int $statementId): string
    {
        return $this->client->getRaw(sprintf('accounts/%s/statements/%d', rawurlencode($accountId), $statementId));
    }
}
