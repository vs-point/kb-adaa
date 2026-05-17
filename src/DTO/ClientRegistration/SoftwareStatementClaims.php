<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\ClientRegistration;

/**
 * Decoded JWT payload of the software statement.
 *
 * Field names follow the JWT claim conventions ({@see https://tools.ietf.org/html/rfc7519})
 * and the KB Client Registration API's vendor-specific extensions.
 *
 * @phpstan-type Claims array<string, mixed>
 */
final readonly class SoftwareStatementClaims
{
    /**
     * @param Claims      $raw            All decoded JWT claims as-is
     * @param string[]    $redirectUris
     * @param string[]    $grantTypes
     * @param string[]    $responseTypes
     */
    public function __construct(
        public array $raw,
        public ?string $iss = null,
        public ?int $iat = null,
        public ?int $exp = null,
        public ?string $vendorName = null,
        public ?string $vendorRegistrationNumber = null,
        public ?string $softwareName = null,
        public ?string $softwareId = null,
        public ?string $softwareVersion = null,
        public array $redirectUris = [],
        public array $grantTypes = [],
        public array $responseTypes = [],
    ) {
    }

    public function isExpired(?int $now = null): bool
    {
        if ($this->exp === null) {
            return false;
        }

        return ($now ?? time()) >= $this->exp;
    }
}
