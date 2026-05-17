<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class CounterParty
{
    public function __construct(
        #[SerializedName('iban')]
        public ?string $iban = null,
        #[SerializedName('name')]
        public ?string $name = null,
        #[SerializedName('accountNo')]
        public ?string $accountNo = null,
        #[SerializedName('bankBic')]
        public ?string $bankBic = null,
        #[SerializedName('bankCode')]
        public ?string $bankCode = null,
    ) {
    }
}
