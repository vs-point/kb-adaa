<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service;

use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\DTO\ClientRegistration\SoftwareStatement;
use VsPoint\KbAdaa\DTO\ClientRegistration\SoftwareStatementPayload;
use VsPoint\KbAdaa\Exception\UnableToParseBodyFromResponse;
use VsPoint\KbAdaa\Http\ClientRegistrationHttpClient;

/**
 * `POST /client-registration/v3/software-statements` — issues a JWT that authenticates your application
 * for subsequent OAuth2 client registration. Requires mTLS with a qualified certificate.
 */
final class ClientRegistrationService
{
    public function __construct(
        private readonly ClientRegistrationHttpClient $http,
        private readonly SerializerInterface $serializer,
    ) {
    }

    /**
     * Requests a software statement from KB. Returns the raw JWT plus its parsed claims.
     *
     * The JWT is valid for 12 months; cache it and re-use until close to expiry.
     */
    public function issue(SoftwareStatementPayload $payload): SoftwareStatement
    {
        $jsonBody = $this->serializer->serialize($payload, 'json');
        $response = $this->http->postJson('software-statements', $jsonBody);
        $body = trim((string) $response->getBody());

        $jwt = $this->extractJwt($body);

        try {
            return SoftwareStatement::fromJwt($jwt);
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($body, $e);
        }
    }

    /**
     * KB returns the raw JWT either as a bare string or wrapped in quotes / a small JSON envelope.
     */
    private function extractJwt(string $body): string
    {
        if ($body === '') {
            return '';
        }

        if ($body[0] === '"') {
            $decoded = json_decode($body, false);

            if (is_string($decoded)) {
                return $decoded;
            }
        }

        if ($body[0] === '{') {
            $decoded = json_decode($body, true);

            if (is_array($decoded)) {
                foreach (['software_statement', 'softwareStatement', 'token', 'jwt'] as $key) {
                    if (isset($decoded[$key]) && is_string($decoded[$key])) {
                        return $decoded[$key];
                    }
                }
            }
        }

        return $body;
    }
}
