<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service\ApplicationRegistration;

use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\DTO\ApplicationRegistration\RegistrationRequest;
use VsPoint\KbAdaa\DTO\ApplicationRegistration\RegistrationResponse;
use VsPoint\KbAdaa\Enum\Environment;
use VsPoint\KbAdaa\Exception\ApplicationRegistrationDecryptionException;
use VsPoint\KbAdaa\Exception\UnableToParseBodyFromResponse;

/**
 * Browser-redirect-based OAuth2 client registration.
 *
 * KB doesn't expose this as a REST endpoint — the user must visit the registration UI in their browser.
 * This service helps you (a) build the redirect URL with the encrypted payload, (b) decrypt the
 * AES-256-GCM-encoded response KB sends back to your `registrationBackUri`.
 *
 * High-level flow:
 *   1. {@see generateEncryptionKey()} — fresh 32-byte AES key, keep it server-side.
 *   2. {@see buildRedirectUrl()} — compose the registration URL with the encrypted request.
 *   3. Redirect the user there; KB authenticates them, returns to your `registrationBackUri`
 *      with `?salt=...&encryptedData=...`.
 *   4. {@see decryptResponse()} — decrypt those query params back into a {@see RegistrationResponse}
 *      containing `client_id` and `client_secret`.
 */
final class ApplicationRegistrationService
{
    private const AES_KEY_BYTES = 32;

    private const GCM_TAG_BYTES = 16;

    private const CIPHER = 'aes-256-gcm';

    public function __construct(
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Generates a fresh AES-256 key suitable for {@see RegistrationRequest::$encryptionKey}.
     *
     * Returns the base64-encoded form (44 chars). Decode with `base64_decode()` to get the raw 32 bytes
     * needed for decryption later.
     */
    public function generateEncryptionKey(): string
    {
        return base64_encode(random_bytes(self::AES_KEY_BYTES));
    }

    /**
     * Builds the full `https://.../saml/register?registrationRequest=<base64>` URL.
     */
    public function buildRedirectUrl(Environment $environment, RegistrationRequest $request): string
    {
        $jsonPayload = $this->serializer->serialize($request, 'json');
        $base64Payload = base64_encode($jsonPayload);

        return $environment->getClientRegistrationUiUrl() . '?registrationRequest=' . rawurlencode($base64Payload);
    }

    /**
     * Decrypts the `?salt=...&encryptedData=...` callback parameters using the AES key you generated earlier.
     *
     * @param string $base64Salt          base64url-encoded GCM IV
     * @param string $base64EncryptedData base64url-encoded ciphertext with a trailing 16-byte GCM tag
     * @param string $base64EncryptionKey base64-encoded 32-byte AES key (the one passed in RegistrationRequest)
     */
    public function decryptResponse(
        string $base64Salt,
        string $base64EncryptedData,
        string $base64EncryptionKey,
    ): RegistrationResponse {
        $salt = self::base64UrlDecode($base64Salt);
        $blob = self::base64UrlDecode($base64EncryptedData);
        $key = base64_decode($base64EncryptionKey, true);

        if ($key === false || strlen($key) !== self::AES_KEY_BYTES) {
            throw new ApplicationRegistrationDecryptionException('Encryption key must decode to exactly 32 bytes.');
        }

        if (strlen($blob) < self::GCM_TAG_BYTES + 1) {
            throw new ApplicationRegistrationDecryptionException('Encrypted blob is too short to contain a GCM tag.');
        }

        $ciphertext = substr($blob, 0, -self::GCM_TAG_BYTES);
        $tag = substr($blob, -self::GCM_TAG_BYTES);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $salt, $tag);

        if ($plaintext === false) {
            throw new ApplicationRegistrationDecryptionException(
                'AES-256-GCM decryption failed (wrong key, corrupted ciphertext, or invalid authentication tag).',
            );
        }

        try {
            /** @var RegistrationResponse $decoded */
            $decoded = $this->serializer->deserialize($plaintext, RegistrationResponse::class, 'json');

            return $decoded;
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($plaintext, $e);
        }
    }

    private static function base64UrlDecode(string $value): string
    {
        $padded = strtr($value, '-_', '+/');
        $padding = strlen($padded) % 4;

        if ($padding !== 0) {
            $padded .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($padded, true);

        if ($decoded === false) {
            throw new ApplicationRegistrationDecryptionException('Invalid base64url input from callback URL.');
        }

        return $decoded;
    }
}
