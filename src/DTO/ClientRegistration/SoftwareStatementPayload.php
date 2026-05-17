<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\ClientRegistration;

use Symfony\Component\Serializer\Attribute\SerializedName;
use VsPoint\KbAdaa\Enum\GrantType;
use VsPoint\KbAdaa\Enum\ResponseType;
use VsPoint\KbAdaa\Enum\TokenEndpointAuthMethod;

/**
 * Body for `POST /client-registration/v3/software-statements`.
 */
final readonly class SoftwareStatementPayload
{
    /**
     * @param string[]                    $redirectUris      OAuth2 callback URIs (https only in production)
     * @param GrantType[]                 $grantTypes        Allowed OAuth2 grant types — usually [AuthorizationCode, RefreshToken]
     * @param ResponseType[]              $responseTypes     Allowed OAuth2 response types — usually [Code]
     * @param string[]                    $contacts          Free-form contact strings, e.g. `"email: hello@example.org"`
     */
    public function __construct(
        #[SerializedName('softwareName')]
        public string $softwareName,
        #[SerializedName('softwareNameEn')]
        public string $softwareNameEn,
        #[SerializedName('softwareId')]
        public string $softwareId,
        #[SerializedName('softwareVersion')]
        public string $softwareVersion,
        #[SerializedName('softwareUri')]
        public string $softwareUri,
        #[SerializedName('redirectUris')]
        public array $redirectUris,
        #[SerializedName('grantTypes')]
        public array $grantTypes = [GrantType::AuthorizationCode, GrantType::RefreshToken],
        #[SerializedName('responseTypes')]
        public array $responseTypes = [ResponseType::Code],
        #[SerializedName('tokenEndpointAuthMethod')]
        public TokenEndpointAuthMethod $tokenEndpointAuthMethod = TokenEndpointAuthMethod::ClientSecretPost,
        #[SerializedName('registrationBackUri')]
        public ?string $registrationBackUri = null,
        #[SerializedName('contacts')]
        public array $contacts = [],
        #[SerializedName('logoUri')]
        public ?string $logoUri = null,
        #[SerializedName('tosUri')]
        public ?string $tosUri = null,
        #[SerializedName('policyUri')]
        public ?string $policyUri = null,
    ) {
    }
}
