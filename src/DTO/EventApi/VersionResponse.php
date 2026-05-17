<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\EventApi;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Response for the `/version` endpoint your Event API must expose.
 *
 * Must always return `1.0` for the current Event API contract.
 */
final readonly class VersionResponse
{
    public function __construct(
        #[SerializedName('version')]
        public string $version = '1.0',
    ) {
    }
}
