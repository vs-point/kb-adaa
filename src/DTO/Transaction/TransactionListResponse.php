<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Transaction;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Paged response from `GET /accounts/{accountId}/transactions`.
 *
 * Same shape as {@see \VsPoint\KbAdaa\DTO\Shared\PageSlice} but typed concretely so PHPStan/IDE know the element type.
 */
final readonly class TransactionListResponse
{
    /**
     * @param Transaction[] $content
     */
    public function __construct(
        #[SerializedName('content')]
        public array $content = [],
        #[SerializedName('totalPages')]
        public ?int $totalPages = null,
        #[SerializedName('pageNumber')]
        public ?int $pageNumber = null,
        #[SerializedName('pageSize')]
        public ?int $pageSize = null,
        #[SerializedName('numberOfElements')]
        public ?int $numberOfElements = null,
        #[SerializedName('first')]
        public ?bool $first = null,
        #[SerializedName('last')]
        public ?bool $last = null,
        #[SerializedName('empty')]
        public ?bool $empty = null,
    ) {
    }
}
