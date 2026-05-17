<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Psr\Http\Message\ResponseInterface;
use VsPoint\KbAdaa\Config\ClientRegistrationConfigInterface;

/**
 * Guzzle wrapper for `/client-registration/v3/software-statements`.
 *
 * Authentication on the wire: mTLS (qualified certificate) + `apiKey` header.
 */
final class ClientRegistrationHttpClient
{
    private readonly Client $client;

    public function __construct(
        ClientRegistrationConfigInterface $config,
        private readonly CorrelationIdGenerator $correlationIdGenerator = new CorrelationIdGenerator(),
        ?Client $httpClient = null,
    ) {
        $guzzleOptions = array_merge(
            [
                'base_uri' => $config->getEnvironment()
                    ->getClientRegistrationBaseUri() . '/',
                'headers' => [
                    'apiKey' => $config->getApiKey(),
                    'Accept' => 'application/json',
                ],
            ],
            $config->getGuzzleCertOptions(),
        );

        $this->client = $httpClient ?? new Client($guzzleOptions);
    }

    public function postJson(string $path, string $jsonBody): ResponseInterface
    {
        try {
            return $this->client->request('POST', ltrim($path, '/'), [
                'headers' => [
                    'x-correlation-id' => $this->correlationIdGenerator->generate(),
                    'Content-Type' => 'application/json',
                ],
                'body' => $jsonBody,
            ]);
        } catch (BadResponseException $e) {
            throw ErrorMapper::fromBadResponse($e, 'POST', $path);
        }
    }
}
