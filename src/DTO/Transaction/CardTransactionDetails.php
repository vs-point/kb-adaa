<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Brick\DateTime\LocalDate;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class CardTransactionDetails
{
    public function __construct(
        #[SerializedName('holdExpirationDate')]
        public ?LocalDate $holdExpirationDate = null,
    ) {
    }
}
