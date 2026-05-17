<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\EventApi;

use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\DTO\EventApi\EventPayload;
use VsPoint\KbAdaa\DTO\EventApi\VersionResponse;
use VsPoint\KbAdaa\Exception\InvalidEventApiKeyException;
use VsPoint\KbAdaa\Exception\UnableToParseBodyFromResponse;

/**
 * Framework-agnostic helpers for implementing the **server side** of the Event API
 * (the endpoints KB calls on your infrastructure).
 *
 * Required endpoints per KB OpenAPI spec (`adaa-event-api.yaml`):
 * - `POST /subscriptions/{subscriptionId}/events` — must return HTTP 204 within 5 s.
 *   Validate `x-api-key` against the value you registered with the subscription;
 *   on mismatch return HTTP 401 (KB will mark the subscription STOPPED on 401/403/404).
 * - `GET /version` — must return `{"version": "1.0"}`. Called during subscription creation
 *   as a health probe; failure prevents new subscriptions from being created.
 *
 * Wire your HTTP framework's request to these helpers; this class deliberately does not
 * depend on PSR-7 or any specific framework so it stays portable.
 */
final class EventApiHandler
{
    public const EVENT_API_VERSION = '1.0';

    public function __construct(
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Parses an incoming `POST /events` request body after validating the shared secret.
     */
    public function handleEvent(string $jsonBody, string $expectedApiKey, string $providedApiKey): EventPayload
    {
        if (!hash_equals($expectedApiKey, $providedApiKey)) {
            throw new InvalidEventApiKeyException('Provided x-api-key does not match the subscription secret.');
        }

        try {
            /** @var EventPayload $payload */
            $payload = $this->serializer->deserialize($jsonBody, EventPayload::class, 'json');

            return $payload;
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($jsonBody, $e);
        }
    }

    public function versionResponse(): VersionResponse
    {
        return new VersionResponse(self::EVENT_API_VERSION);
    }

    public function versionResponseJson(): string
    {
        return $this->serializer->serialize($this->versionResponse(), 'json');
    }

    /**
     * Builds the KB-format error envelope `{ "errors": [{ "code"?, "message" }] }` as a JSON string,
     * ready to be returned from your controller for HTTP 400/401/etc. responses.
     */
    public function errorResponseJson(string $message, ?string $code = null): string
    {
        $error = [
            'message' => $message,
        ];

        if ($code !== null) {
            $error['code'] = $code;
        }

        return json_encode([
            'errors' => [$error],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
