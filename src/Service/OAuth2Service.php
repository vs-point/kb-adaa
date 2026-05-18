<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service;

use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\Config\OAuth2ConfigInterface;
use VsPoint\KbAdaa\DTO\OAuth2\TokenResponse;
use VsPoint\KbAdaa\Enum\GrantType;
use VsPoint\KbAdaa\Enum\ResponseType;
use VsPoint\KbAdaa\Enum\Scope;
use VsPoint\KbAdaa\Exception\UnableToParseBodyFromResponse;
use VsPoint\KbAdaa\Http\OAuth2HttpClient;
use VsPoint\KbAdaa\Token\AccessToken;

/**
 * OAuth2 token endpoint operations + helper for building the authorisation URL.
 *
 * `redirect_uri` is taken from {@see OAuth2ConfigInterface::getRedirectUri()} on every call —
 * KB requires it even on `refresh_token` grants (KB-specific quirk).
 */
final class OAuth2Service
{
    public function __construct(
        private readonly OAuth2HttpClient $http,
        private readonly OAuth2ConfigInterface $config,
        private readonly SerializerInterface $serializer,
    ) {
    }

    /**
     * Builds the URL the user must visit in a browser to log in to KB and grant consent.
     *
     * After successful login, KB redirects to the config's `redirectUri` with a `?code=...&state=...`
     * query string. Pass that `code` into {@see self::exchangeAuthorizationCode()}.
     *
     * @param Scope[] $scopes
     */
    public function buildAuthorizationUrl(
        array $scopes,
        ?string $state = null,
        ResponseType $responseType = ResponseType::Code,
    ): string {
        $params = [
            'response_type' => $responseType->value,
            'client_id' => $this->config->getClientId(),
            'redirect_uri' => $this->config->getRedirectUri(),
            'scope' => implode(' ', array_map(static fn (Scope $s): string => $s->value, $scopes)),
        ];

        if ($state !== null) {
            $params['state'] = $state;
        }

        $base = rtrim($this->config->getEnvironment()->getAuthorizationUrl(), '/');

        return $base . '?' . http_build_query($params);
    }

    /**
     * Exchanges an authorisation `code` (valid 2 minutes) for an access+refresh token pair.
     */
    public function exchangeAuthorizationCode(string $code): TokenResponse
    {
        return $this->postForm([
            'grant_type' => GrantType::AuthorizationCode->value,
            'code' => $code,
            'redirect_uri' => $this->config->getRedirectUri(),
            'client_id' => $this->config->getClientId(),
            'client_secret' => $this->config->getClientSecret(),
        ]);
    }

    /**
     * Refreshes an expired access token using the long-lived refresh token (12 months).
     */
    public function refresh(string $refreshToken): TokenResponse
    {
        return $this->postForm([
            'grant_type' => GrantType::RefreshToken->value,
            'refresh_token' => $refreshToken,
            'redirect_uri' => $this->config->getRedirectUri(),
            'client_id' => $this->config->getClientId(),
            'client_secret' => $this->config->getClientSecret(),
        ]);
    }

    /**
     * Convenience: exchange an authorisation code and immediately materialise the result as
     * an {@see AccessToken} ready to be passed to a {@see \VsPoint\KbAdaa\Token\TokenStorageInterface}.
     */
    public function exchangeAuthorizationCodeForToken(string $code, ?int $now = null): AccessToken
    {
        $response = $this->exchangeAuthorizationCode($code);

        if ($response->refreshToken === null || $response->refreshToken === '') {
            throw new \RuntimeException(
                'OAuth2 token endpoint returned no refresh_token on the authorization_code grant — '
                . 'cannot construct an AccessToken without one. Inspect the raw response.',
            );
        }

        return new AccessToken(
            accessToken: $response->accessToken,
            refreshToken: $response->refreshToken,
            expiresAt: ($now ?? time()) + $response->expiresIn,
            scope: $response->scope,
            tokenType: $response->tokenType,
        );
    }

    /**
     * @param array<string, string> $formParams
     */
    private function postForm(array $formParams): TokenResponse
    {
        $response = $this->http->postForm('access_token', $formParams);
        $body = (string) $response->getBody();

        try {
            /** @var TokenResponse $token */
            $token = $this->serializer->deserialize($body, TokenResponse::class, 'json');

            return $token;
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($body, $e);
        }
    }
}
