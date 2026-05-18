<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Psr\Http\Message\ResponseInterface;
use VsPoint\KbAdaa\Config\KbAdaaConfigInterface;
use VsPoint\KbAdaa\Exception\AccessTokenExpiredException;
use VsPoint\KbAdaa\Exception\AccessTokenNotFoundException;
use VsPoint\KbAdaa\Exception\KbAdaaApiException;
use VsPoint\KbAdaa\Exception\TokenRefreshFailedException;
use VsPoint\KbAdaa\Exception\UnauthorisedException;
use VsPoint\KbAdaa\Service\OAuth2Service;
use VsPoint\KbAdaa\Token\AccessToken;
use VsPoint\KbAdaa\Token\TokenStorageInterface;

/**
 * Guzzle wrapper for all `/adaa/v2/*` endpoints.
 *
 * Authentication on the wire: `apiKey` header + `Authorization: Bearer <access_token>`.
 *
 * If an {@see OAuth2Service} is provided, the client transparently refreshes the access token before
 * making a request whenever the stored token is missing/expired, and retries once on a server-side 401.
 * Without OAuth2Service the stored access token is used as-is — any 401 propagates to the caller.
 */
final class KbAdaaHttpClient
{
    private readonly Client $client;

    private readonly string $apiKey;

    public function __construct(
        KbAdaaConfigInterface $config,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ?OAuth2Service $oauth2 = null,
        private readonly CorrelationIdGenerator $correlationIdGenerator = new CorrelationIdGenerator(),
        ?Client $httpClient = null,
    ) {
        $this->apiKey = $config->getApiKey();

        $this->client = $httpClient ?? new Client([
            'base_uri' => $config->getEnvironment()
                ->getAdaaBaseUri() . '/',
            'headers' => [
                'apiKey' => $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * @param array<string, string|int> $query
     */
    public function get(string $path, array $query = []): ResponseInterface
    {
        return $this->request('GET', $path, [
            'query' => $query,
        ]);
    }

    public function getRaw(string $path): string
    {
        $response = $this->request('GET', $path, [
            'headers' => [
                'Accept' => '*/*',
            ],
        ]);

        return (string) $response->getBody();
    }

    public function postJson(string $path, string $jsonBody): ResponseInterface
    {
        return $this->request('POST', $path, [
            'body' => $jsonBody,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    public function delete(string $path): ResponseInterface
    {
        return $this->request('DELETE', $path);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function request(string $method, string $path, array $options = []): ResponseInterface
    {
        $token = $this->loadValidAccessToken();
        $options = $this->withCommonHeaders($options, $token);

        try {
            return $this->client->request($method, ltrim($path, '/'), $options);
        } catch (BadResponseException $e) {
            if ($e->getResponse()->getStatusCode() === 401 && $this->oauth2 !== null) {
                $token = $this->forceRefresh($token);
                $options = $this->withCommonHeaders($options, $token);

                try {
                    return $this->client->request($method, ltrim($path, '/'), $options);
                } catch (BadResponseException $retry) {
                    throw ErrorMapper::fromBadResponse($retry, $method, $path);
                }
            }

            throw ErrorMapper::fromBadResponse($e, $method, $path);
        }
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function withCommonHeaders(array $options, AccessToken $token): array
    {
        $headers = $options['headers'] ?? [];
        $headers['x-correlation-id'] = $this->correlationIdGenerator->generate();
        $headers['Authorization'] = sprintf('%s %s', $token->tokenType, $token->accessToken);
        $options['headers'] = $headers;

        return $options;
    }

    private function loadValidAccessToken(): AccessToken
    {
        $token = $this->tokenStorage->load();

        if ($token === null) {
            throw new AccessTokenNotFoundException(
                'No access token in TokenStorage. Obtain one via OAuth2Service::exchangeAuthorizationCode() first.',
                401,
                '',
            );
        }

        if ($token->isExpired()) {
            if ($this->oauth2 === null) {
                throw new AccessTokenExpiredException(
                    'Access token expired and no OAuth2Service is configured for auto-refresh.',
                    401,
                    '',
                );
            }

            $token = $this->refreshAndSave($token);
        }

        return $token;
    }

    private function forceRefresh(AccessToken $token): AccessToken
    {
        if ($this->oauth2 === null) {
            throw new UnauthorisedException('Got 401 from KB and no OAuth2Service is available to refresh.', 401, '');
        }

        return $this->refreshAndSave($token);
    }

    private function refreshAndSave(AccessToken $token): AccessToken
    {
        // Callers (loadValidAccessToken, forceRefresh) guarantee $this->oauth2 !== null here.
        assert($this->oauth2 !== null);

        try {
            $response = $this->oauth2->refresh($token->refreshToken);
        } catch (KbAdaaApiException $e) {
            $this->tokenStorage->clear();

            throw new TokenRefreshFailedException(
                'Failed to refresh access token; stored refresh token may have expired.',
                $e->getHttpStatus(),
                $e->getResponseBody(),
                $e->getErrorCode(),
                $e,
            );
        }

        $fresh = $token->withRefreshedAccess(
            accessToken: $response->accessToken,
            expiresAt: time() + $response->expiresIn,
            newRefreshToken: $response->refreshToken !== null && $response->refreshToken !== ''
                ? $response->refreshToken
                : null,
            scope: $response->scope !== '' ? $response->scope : null,
        );

        $this->tokenStorage->save($fresh);

        return $fresh;
    }
}
