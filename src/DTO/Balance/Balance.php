<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Balance;

use Brick\DateTime\ZonedDateTime;
use Symfony\Component\Serializer\Attribute\SerializedName;
use VsPoint\KbAdaa\DTO\Shared\Amount;
use VsPoint\KbAdaa\Enum\BalanceType;
use VsPoint\KbAdaa\Enum\CreditDebitIndicator;

final readonly class Balance
{
    public function __construct(
        #[SerializedName('type')]
        public ?BalanceType $type = null,
        #[SerializedName('creditDebitIndicator')]
        public ?CreditDebitIndicator $creditDebitIndicator = null,
        #[SerializedName('amount')]
        public ?Amount $amount = null,
        #[SerializedName('validAt')]
        public ?ZonedDateTime $validAt = null,
        #[SerializedName('creditLine')]
        public ?CreditLine $creditLine = null,
    ) {
    }
}
