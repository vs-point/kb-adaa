<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\ClientRegistration;

/**
 * Result of `POST /client-registration/v3/software-statements`.
 *
 * KB returns the raw JWT as the response body. We store the original token plus the parsed claims
 * so callers don't need a separate JWT library to inspect expiry / issuer.
 */
final readonly class SoftwareStatement
{
    public function __construct(
        /**
         * Raw JWT string `header.payload.signature` — pass back into application registration.
         */
        public string $token,
        /**
         * Parsed claims from the payload.
         */
        public SoftwareStatementClaims $claims,
    ) {
    }

    /**
     * Parses a raw JWT (no signature verification — KB is the trusted issuer behind mTLS)
     * and returns a SoftwareStatement instance with both the original token and parsed claims.
     */
    public static function fromJwt(string $jwt): self
    {
        $parts = explode('.', $jwt);

        if (count($parts) !== 3) {
            throw new \RuntimeException('Software statement JWT must have three dot-separated segments.');
        }

        $payload = self::base64UrlDecode($parts[1]);
        $raw = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);

        if (!is_array($raw)) {
            throw new \RuntimeException('Software statement JWT payload is not a JSON object.');
        }

        $claims = new SoftwareStatementClaims(
            raw: $raw,
            iss: self::stringOrNull($raw, 'iss'),
            iat: self::intOrNull($raw, 'iat'),
            exp: self::intOrNull($raw, 'exp'),
            vendorName: self::stringOrNull($raw, 'vendorName'),
            vendorRegistrationNumber: self::stringOrNull($raw, 'vendorRegistrationNumber'),
            softwareName: self::stringOrNull($raw, 'softwareName'),
            softwareId: self::stringOrNull($raw, 'softwareId'),
            softwareVersion: self::stringOrNull($raw, 'softwareVersion'),
            redirectUris: self::stringList($raw, 'redirectUris'),
            grantTypes: self::stringList($raw, 'grantTypes'),
            responseTypes: self::stringList($raw, 'responseTypes'),
        );

        return new self($jwt, $claims);
    }

    private static function base64UrlDecode(string $segment): string
    {
        $padded = strtr($segment, '-_', '+/');
        $padding = strlen($padded) % 4;

        if ($padding !== 0) {
            $padded .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($padded, true);

        if ($decoded === false) {
            throw new \RuntimeException('Invalid base64url segment in software statement JWT.');
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $arr
     */
    private static function stringOrNull(array $arr, string $key): ?string
    {
        return isset($arr[$key]) && is_string($arr[$key]) ? $arr[$key] : null;
    }

    /**
     * @param array<string, mixed> $arr
     */
    private static function intOrNull(array $arr, string $key): ?int
    {
        return isset($arr[$key]) && is_int($arr[$key]) ? $arr[$key] : null;
    }

    /**
     * @param array<string, mixed> $arr
     * @return string[]
     */
    private static function stringList(array $arr, string $key): array
    {
        if (!isset($arr[$key]) || !is_array($arr[$key])) {
            return [];
        }

        return array_values(array_filter($arr[$key], 'is_string'));
    }
}
