<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\OAuth2;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Response from `POST /oauth2/v3/access_token`, for both `authorization_code` and `refresh_token` grants.
 *
 * `refresh_token` is **nullable** because KB doesn't rotate it on `refresh_token` grants — only the
 * initial `authorization_code` grant returns one. Per OAuth2 spec (RFC 6749 §5.1), refresh tokens
 * are optional in the response.
 */
final readonly class TokenResponse
{
    public function __construct(
        #[SerializedName('access_token')]
        public string $accessToken,
        #[SerializedName('refresh_token')]
        public ?string $refreshToken = null,
        #[SerializedName('token_type')]
        public string $tokenType = 'Bearer',
        /**
         * Lifetime of the access_token in seconds (typically 180).
         */
        #[SerializedName('expires_in')]
        public int $expiresIn = 0,
        /**
         * Space-separated list of granted scopes.
         */
        #[SerializedName('scope')]
        public string $scope = '',
    ) {
    }
}
