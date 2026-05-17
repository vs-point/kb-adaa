<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Psr\Http\Message\ResponseInterface;
use VsPoint\KbAdaa\Config\OAuth2ConfigInterface;

/**
 * Thin Guzzle wrapper for the OAuth2 token endpoint (`/oauth2/v3/access_token`).
 *
 * The endpoint accepts `application/x-www-form-urlencoded` bodies and returns JSON.
 * No mTLS; only the `apiKey` header authenticates the caller (the body authenticates the OAuth2 client).
 */
final class OAuth2HttpClient
{
    private readonly Client $client;

    private readonly string $apiKey;

    public function __construct(
        OAuth2ConfigInterface $config,
        private readonly CorrelationIdGenerator $correlationIdGenerator = new CorrelationIdGenerator(),
        ?Client $httpClient = null,
    ) {
        $this->apiKey = $config->getApiKey();

        $this->client = $httpClient ?? new Client([
            'base_uri' => $config->getEnvironment()
                ->getOAuth2BaseUri() . '/',
            'headers' => [
                'apiKey' => $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * @param array<string, string> $formParams
     */
    public function postForm(string $path, array $formParams): ResponseInterface
    {
        try {
            return $this->client->request('POST', ltrim($path, '/'), [
                'headers' => [
                    'x-correlation-id' => $this->correlationIdGenerator->generate(),
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'form_params' => $formParams,
            ]);
        } catch (BadResponseException $e) {
            throw ErrorMapper::fromBadResponse($e, 'POST', $path);
        }
    }
}
