<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\ApplicationRegistration;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Decrypted body that lands on your `registrationBackUri` after a successful client registration.
 */
final readonly class RegistrationResponse
{
    /**
     * @param string[] $redirectUris
     * @param string[] $scopes
     * @param string[] $grantTypes
     */
    public function __construct(
        #[SerializedName('client_id')]
        public string $clientId,
        #[SerializedName('client_secret')]
        public string $clientSecret,
        #[SerializedName('client_name')]
        public ?string $clientName = null,
        /**
         * Array of registered redirect URIs per RFC 7591 §3.2.1.
         */
        #[SerializedName('redirect_uris')]
        public array $redirectUris = [],
        #[SerializedName('scopes')]
        public array $scopes = [],
        #[SerializedName('token_endpoint_auth_method')]
        public ?string $tokenEndpointAuthMethod = null,
        #[SerializedName('grant_types')]
        public array $grantTypes = [],
        #[SerializedName('registration_client_uri')]
        public ?string $registrationClientUri = null,
        #[SerializedName('client_id_issued_at')]
        public ?int $clientIdIssuedAt = null,
    ) {
    }
}
