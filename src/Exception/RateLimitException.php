<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * HTTP 429 — too many requests.
 *
 * Common ADAA business codes mapped here:
 * - REQUEST_IS_THROTTLED  — one download per hour limit for /transactions; subscribe via Event API
 * - generic OAuth2 token request rate limit (excessive access token refreshes)
 */
final class RateLimitException extends KbAdaaApiException
{
    public function __construct(
        string $message,
        string $responseBody,
        ?string $errorCode = null,
        private readonly ?int $retryAfterSeconds = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 429, $responseBody, $errorCode, $previous);
    }

    public function getRetryAfterSeconds(): ?int
    {
        return $this->retryAfterSeconds;
    }
}
