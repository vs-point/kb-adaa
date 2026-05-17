<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Integration;

use Brick\DateTime\Duration;
use Brick\DateTime\TimeZone;
use Brick\DateTime\ZonedDateTime;
use VsPoint\KbAdaa\DTO\Transaction\TransactionQuery;

final class TransactionsTest extends AbstractIntegrationTest
{
    public function testListReturnsTransactionPage(): void
    {
        $now = ZonedDateTime::now(TimeZone::utc());
        $from = $now->minusDuration(Duration::ofDays(30));

        $page = $this->client->transactions->list(
            $this->accountId,
            new TransactionQuery(fromDateTime: $from, toDateTime: $now, page: 0, size: 10),
        );

        self::assertNotNull($page->pageNumber);
        self::assertNotNull($page->pageSize);
        self::assertSame(0, $page->pageNumber);
    }
}
