<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Brick\DateTime\ZonedDateTime;

/**
 * Query parameters for `GET /accounts/{accountId}/transactions`.
 *
 * Notes from the KB documentation:
 * - Date range may span up to **2 years**.
 * - When neither `fromDateTime` nor `toDateTime` is given, only the **last 90 days** are returned.
 * - `size` is capped at **100** records per page (KB-enforced).
 * - The next page must be requested **within 10 seconds** of the previous response, otherwise KB drops the cursor.
 */
final readonly class TransactionQuery
{
    public function __construct(
        public ?ZonedDateTime $fromDateTime = null,
        public ?ZonedDateTime $toDateTime = null,
        public ?int $page = null,
        public ?int $size = null,
    ) {
    }

    /**
     * @return array<string, string|int>
     */
    public function toArray(): array
    {
        $params = [];

        if ($this->fromDateTime !== null) {
            $params['fromDateTime'] = (string) $this->fromDateTime;
        }

        if ($this->toDateTime !== null) {
            $params['toDateTime'] = (string) $this->toDateTime;
        }

        if ($this->page !== null) {
            $params['page'] = $this->page;
        }

        if ($this->size !== null) {
            $params['size'] = $this->size;
        }

        return $params;
    }
}
