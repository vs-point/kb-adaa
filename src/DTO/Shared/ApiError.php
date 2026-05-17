<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Shared;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Single error entry inside the KB error envelope `{ "errors": [ ... ] }`.
 */
final readonly class ApiError
{
    public function __construct(
        #[SerializedName('code')]
        public ?string $code = null,
        #[SerializedName('message')]
        public ?string $message = null,
        /**
         * @var array<string, mixed>|null
         */
        #[SerializedName('additionalInfo')]
        public ?array $additionalInfo = null,
    ) {
    }
}
