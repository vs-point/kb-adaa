<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Account;

use Brick\Money\Currency;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * One account accessible via ADAA.
 *
 * `accountId` is the opaque, base64-encoded identifier used in subsequent ADAA URLs.
 * KB explicitly recommends caching `accountId` — it does not change between calls.
 */
final readonly class Account
{
    public function __construct(
        #[SerializedName('accountId')]
        public ?string $accountId = null,
        #[SerializedName('iban')]
        public ?string $iban = null,
        #[SerializedName('currency')]
        public ?Currency $currency = null,
        #[SerializedName('nameI18N')]
        public ?string $nameI18N = null,
        #[SerializedName('productI18N')]
        public ?string $productI18N = null,
    ) {
    }
}
