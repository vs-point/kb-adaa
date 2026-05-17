<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Statement;

use Brick\DateTime\ZonedDateTime;

final readonly class StatementListQuery
{
    public function __construct(
        public ZonedDateTime $dateFrom,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'dateFrom' => (string) $this->dateFrom,
        ];
    }
}
