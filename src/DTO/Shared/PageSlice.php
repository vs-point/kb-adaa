<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Shared;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Generic Spring-like page wrapper used by ADAA's pageable endpoints.
 *
 * @template T of object
 */
final readonly class PageSlice
{
    /**
     * @param T[] $content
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
