<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class References
{
    public function __construct(
        /**
         * Bank's unique reference associated with the payment.
         * **Use this to pair PDNG → BOOK transitions** as transactions move from pending to booked.
         */
        #[SerializedName('accountServicer')]
        public ?string $accountServicer = null,
        #[SerializedName('receiver')]
        public ?string $receiver = null,
        #[SerializedName('myDescription')]
        public ?string $myDescription = null,
    ) {
    }
}
