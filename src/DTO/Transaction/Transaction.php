<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Brick\DateTime\LocalDate;
use Brick\DateTime\ZonedDateTime;
use Symfony\Component\Serializer\Attribute\SerializedName;
use VsPoint\KbAdaa\DTO\Shared\Amount;
use VsPoint\KbAdaa\Enum\CreditDebitIndicator;
use VsPoint\KbAdaa\Enum\TransactionStatus;
use VsPoint\KbAdaa\Enum\TransactionType;

final readonly class Transaction
{
    public function __construct(
        #[SerializedName('lastUpdated')]
        public ?ZonedDateTime $lastUpdated = null,
        /**
         * `KB` for KB-internal accounts and similar issuer-defined codes.
         */
        #[SerializedName('accountType')]
        public ?string $accountType = null,
        #[SerializedName('entryReference')]
        public ?string $entryReference = null,
        #[SerializedName('iban')]
        public ?string $iban = null,
        #[SerializedName('creditDebitIndicator')]
        public ?CreditDebitIndicator $creditDebitIndicator = null,
        #[SerializedName('transactionType')]
        public ?TransactionType $transactionType = null,
        #[SerializedName('bankTransactionCode')]
        public ?BankTransactionCode $bankTransactionCode = null,
        #[SerializedName('amount')]
        public ?Amount $amount = null,
        #[SerializedName('bookingDate')]
        public ?LocalDate $bookingDate = null,
        #[SerializedName('valueDate')]
        public ?LocalDate $valueDate = null,
        /**
         * Originally instructed amount (before any FX conversion).
         */
        #[SerializedName('instructed')]
        public ?Amount $instructed = null,
        #[SerializedName('status')]
        public ?TransactionStatus $status = null,
        #[SerializedName('counterParty')]
        public ?CounterParty $counterParty = null,
        #[SerializedName('references')]
        public ?References $references = null,
        #[SerializedName('additionalTransactionInformation')]
        public ?string $additionalTransactionInformation = null,
        #[SerializedName('cardTransactionDetails')]
        public ?CardTransactionDetails $cardTransactionDetails = null,
    ) {
    }
}
