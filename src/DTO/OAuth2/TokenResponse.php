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
        /**
         * Lifetime of the access_token in seconds (typically 180). RFC 6749 §5.1 makes this
         * RECOMMENDED, not REQUIRED — but KB always returns it, and treating it as required
         * makes a malformed response fail loudly instead of producing an instantly-expired token.
         */
        #[SerializedName('expires_in')]
        public int $expiresIn,
        #[SerializedName('refresh_token')]
        public ?string $refreshToken = null,
        #[SerializedName('token_type')]
        public string $tokenType = 'Bearer',
        /**
         * Space-separated list of granted scopes.
         */
        #[SerializedName('scope')]
        public string $scope = '',
    ) {
    }
}
