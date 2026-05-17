<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Http;

use GuzzleHttp\Exception\BadResponseException;
use Psr\Http\Message\ResponseInterface;
use VsPoint\KbAdaa\Exception\ForbiddenException;
use VsPoint\KbAdaa\Exception\InvalidRequestException;
use VsPoint\KbAdaa\Exception\KbAdaaApiException;
use VsPoint\KbAdaa\Exception\NotFoundException;
use VsPoint\KbAdaa\Exception\RateLimitException;
use VsPoint\KbAdaa\Exception\UnauthorisedException;

/**
 * Centralises mapping of Guzzle BadResponseException → typed KB ADAA exceptions.
 *
 * The KB error envelope is `{ "errors": [ { "code": "...", "message": "..." } ] }`;
 * the first error's `code` becomes {@see KbAdaaApiException::getErrorCode()}.
 */
final class ErrorMapper
{
    public static function fromBadResponse(
        BadResponseException $e,
        string $method,
        string $path,
    ): KbAdaaApiException {
        $response = $e->getResponse();
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $errorCode = self::extractFirstErrorCode($body);

        $message = sprintf(
            'KB ADAA API error: %s %s — HTTP %d%s',
            $method,
            $path,
            $status,
            $errorCode !== null ? sprintf(' [%s]', $errorCode) : '',
        );

        return match ($status) {
            400 => new InvalidRequestException($message, 400, $body, $errorCode, $e),
            401 => new UnauthorisedException($message, 401, $body, $errorCode, $e),
            403 => new ForbiddenException($message, 403, $body, $errorCode, $e),
            404 => new NotFoundException($message, 404, $body, $errorCode, $e),
            429 => new RateLimitException(
                $message,
                $body,
                $errorCode,
                self::headerInt($response, 'Retry-After'),
                $e,
            ),
            default => new KbAdaaApiException($message, $status, $body, $errorCode, $e),
        };
    }

    public static function extractFirstErrorCode(string $body): ?string
    {
        if ($body === '') {
            return null;
        }

        try {
            $decoded = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($decoded) || !isset($decoded['errors'][0]['code'])) {
            return null;
        }

        $code = $decoded['errors'][0]['code'];

        return is_string($code) ? $code : null;
    }

    private static function headerInt(ResponseInterface $response, string $name): ?int
    {
        $value = $response->getHeaderLine($name);

        return $value !== '' && ctype_digit($value) ? (int) $value : null;
    }
}
