<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Config;

use VsPoint\KbAdaa\Enum\Environment;

/**
 * PKCS#12 (.p12 / .pfx) mTLS config — qualified certificate is read from a `.p12` file
 * (or raw bytes) and parsed via `openssl_pkcs12_read()` at construction time.
 *
 * Convenience over {@see ClientRegistrationInlineConfig}: no manual `openssl_pkcs12_read()` boilerplate.
 * Output PEM strings are then passed inline through `CURLOPT_SSLCERT_BLOB` / `CURLOPT_SSLKEY_BLOB`,
 * so no temporary files are written to disk.
 *
 * **Heads-up:** `openssl_pkcs12_read()` on OpenSSL ≥ 3.x rejects `.p12` files encrypted with
 * legacy algorithms (RC2 / 3DES) — common in older Windows exports from I.CA. If the constructor
 * throws, fall back to a one-time `openssl pkcs12` conversion and use {@see ClientRegistrationConfig}
 * or {@see ClientRegistrationInlineConfig} instead.
 */
final readonly class ClientRegistrationP12Config implements ClientRegistrationConfigInterface
{
    public string $certPem;

    public string $keyPem;

    public function __construct(
        public string $apiKey,
        string $p12Content,
        public string $p12Password = '',
        public Environment $environment = Environment::Sandbox,
    ) {
        $certs = [];
        if (!openssl_pkcs12_read($p12Content, $certs, $p12Password)) {
            throw new \RuntimeException(
                'Failed to parse PKCS#12 certificate: ' . (openssl_error_string() ?: 'unknown error')
                . '. Tip: OpenSSL 3.x rejects legacy RC2/3DES-encrypted .p12 files — convert via "openssl pkcs12" first.',
            );
        }

        if (!isset($certs['cert'], $certs['pkey']) || !is_string($certs['cert']) || !is_string($certs['pkey'])) {
            throw new \RuntimeException('PKCS#12 file does not contain both a certificate and a private key.');
        }

        $this->certPem = $certs['cert'];
        $this->keyPem = $certs['pkey'];
    }

    /**
     * Convenience factory: load a `.p12` file from disk and parse it.
     */
    public static function fromFile(
        string $apiKey,
        string $p12Path,
        string $p12Password = '',
        Environment $environment = Environment::Sandbox,
    ): self {
        $content = @file_get_contents($p12Path);

        if ($content === false) {
            throw new \RuntimeException(sprintf('Cannot read PKCS#12 file at "%s".', $p12Path));
        }

        return new self($apiKey, $content, $p12Password, $environment);
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getEnvironment(): Environment
    {
        return $this->environment;
    }

    public function getGuzzleCertOptions(): array
    {
        return [
            'curl' => [
                CURLOPT_SSLCERT_BLOB => $this->certPem,
                CURLOPT_SSLKEY_BLOB => $this->keyPem,
            ],
        ];
    }
}
