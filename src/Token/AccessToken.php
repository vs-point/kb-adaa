<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Token;

/**
 * Immutable in-memory representation of an OAuth2 token pair.
 *
 * `accessToken` is short-lived (3 minutes); `refreshToken` lives up to 12 months
 * and is exchanged for a new access token (and possibly a new refresh token).
 */
final readonly class AccessToken
{
    public function __construct(
        public string $accessToken,
        public string $refreshToken,
        /**
         * Unix timestamp (UTC, seconds) when the access token expires.
         */
        public int $expiresAt,
        /**
         * Space-separated list of granted scopes, e.g. "adaa card_data".
         */
        public string $scope,
        public string $tokenType = 'Bearer',
    ) {
    }

    /**
     * Treats the token as expired a few seconds before its actual expiry, to avoid races
     * where a request fires with a token that expires mid-flight.
     */
    public function isExpired(?int $now = null, int $skewSeconds = 30): bool
    {
        $now ??= time();

        return $now >= ($this->expiresAt - $skewSeconds);
    }

    /**
     * Re-issued token from a refresh response. Preserves the old refresh token
     * if the server did not return a new one (some servers rotate, others don't).
     */
    public function withRefreshedAccess(
        string $accessToken,
        int $expiresAt,
        ?string $newRefreshToken = null,
        ?string $scope = null,
    ): self {
        return new self(
            accessToken: $accessToken,
            refreshToken: $newRefreshToken ?? $this->refreshToken,
            expiresAt: $expiresAt,
            scope: $scope ?? $this->scope,
            tokenType: $this->tokenType,
        );
    }
}
