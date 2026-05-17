<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class BankTransactionCode
{
    public function __construct(
        #[SerializedName('code')]
        public ?string $code = null,
        /**
         * Code issuer — `CBA` for Czech Banking Association codes.
         */
        #[SerializedName('issuer')]
        public ?string $issuer = null,
    ) {
    }
}
