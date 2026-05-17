<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Statement;

use Brick\DateTime\LocalDate;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class Statement
{
    public function __construct(
        #[SerializedName('issued')]
        public ?LocalDate $issued = null,
        #[SerializedName('sequenceNumber')]
        public ?int $sequenceNumber = null,
        #[SerializedName('pagesCount')]
        public ?int $pagesCount = null,
        #[SerializedName('statementId')]
        public ?int $statementId = null,
        #[SerializedName('archive')]
        public ?bool $archive = null,
    ) {
    }
}
