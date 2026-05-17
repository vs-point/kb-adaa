<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\Config\ClientRegistrationP12Config;
use VsPoint\KbAdaa\Enum\Environment;

final class ClientRegistrationP12ConfigTest extends TestCase
{
    /**
     * Generates a throwaway self-signed certificate, packs it into a PKCS#12 blob,
     * and verifies that the config extracts both cert and key into Guzzle blob options.
     */
    public function testParsesGeneratedP12BlobAndExposesGuzzleBlobOptions(): void
    {
        [$p12Content, $password] = $this->generateSelfSignedP12();

        $config = new ClientRegistrationP12Config(
            apiKey: 'cr-api-key',
            p12Content: $p12Content,
            p12Password: $password,
            environment: Environment::Sandbox,
        );

        self::assertSame('cr-api-key', $config->getApiKey());
        self::assertSame(Environment::Sandbox, $config->getEnvironment());
        self::assertStringContainsString('BEGIN CERTIFICATE', $config->certPem);
        self::assertStringContainsString('PRIVATE KEY', $config->keyPem);

        $guzzleOptions = $config->getGuzzleCertOptions();
        self::assertArrayHasKey('curl', $guzzleOptions);
        self::assertArrayHasKey(CURLOPT_SSLCERT_BLOB, $guzzleOptions['curl']);
        self::assertArrayHasKey(CURLOPT_SSLKEY_BLOB, $guzzleOptions['curl']);
        self::assertSame($config->certPem, $guzzleOptions['curl'][CURLOPT_SSLCERT_BLOB]);
        self::assertSame($config->keyPem, $guzzleOptions['curl'][CURLOPT_SSLKEY_BLOB]);
    }

    public function testThrowsOnWrongPassword(): void
    {
        [$p12Content] = $this->generateSelfSignedP12(password: 'correct');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to parse PKCS#12');

        new ClientRegistrationP12Config(
            apiKey: 'k',
            p12Content: $p12Content,
            p12Password: 'wrong',
        );
    }

    public function testFromFileLoadsAndParses(): void
    {
        [$p12Content, $password] = $this->generateSelfSignedP12();
        $tmpPath = tempnam(sys_get_temp_dir(), 'kbadaa-p12-');
        self::assertNotFalse($tmpPath);
        file_put_contents($tmpPath, $p12Content);

        try {
            $config = ClientRegistrationP12Config::fromFile(
                apiKey: 'k',
                p12Path: $tmpPath,
                p12Password: $password,
            );

            self::assertStringContainsString('BEGIN CERTIFICATE', $config->certPem);
            self::assertStringContainsString('PRIVATE KEY', $config->keyPem);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function testFromFileThrowsOnMissingFile(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot read PKCS#12 file');

        ClientRegistrationP12Config::fromFile(apiKey: 'k', p12Path: '/nonexistent/cert.p12');
    }

    /**
     * @return array{0: string, 1: string} [p12 binary content, password]
     */
    private function generateSelfSignedP12(string $password = 'test12345'): array
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2_048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        self::assertNotFalse($key);

        $csr = openssl_csr_new(
            ['commonName' => 'kb-adaa test'],
            $key,
            ['digest_alg' => 'sha256'],
        );
        self::assertNotFalse($csr);

        $cert = openssl_csr_sign($csr, null, $key, days: 1, options: ['digest_alg' => 'sha256']);
        self::assertNotFalse($cert);

        $p12 = '';
        $ok = openssl_pkcs12_export($cert, $p12, $key, $password);
        self::assertTrue($ok, 'openssl_pkcs12_export failed: ' . openssl_error_string());

        return [$p12, $password];
    }
}
