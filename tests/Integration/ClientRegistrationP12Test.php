<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Integration;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\Config\ClientRegistrationP12Config;
use VsPoint\KbAdaa\Enum\Environment;
use VsPoint\KbAdaa\Http\ClientRegistrationHttpClient;

/**
 * Smoke test that a real `.p12` file from KB / I.CA / PostSignum can be parsed and the resulting
 * Guzzle blob options are accepted by libcurl.
 *
 * We can't actually call `POST /software-statements` here without burning a real registration,
 * so the assertion is limited to "no exception during config + HTTP client construction".
 *
 * Required env vars:
 *   KB_CR_API_KEY       — Client Registration apiKey from developers.kb.cz
 *   KB_CR_P12_PATH      — absolute path to .p12 file with qualified certificate
 *   KB_CR_P12_PASSWORD  — password to the .p12 (optional, default empty string)
 *
 * Skipped automatically if any required variable is missing.
 *
 * Note: on OpenSSL ≥ 3.x this fails on legacy RC2/3DES-encrypted .p12 files — convert via
 * `openssl pkcs12` first if you hit that.
 */
final class ClientRegistrationP12Test extends TestCase
{
    public function testCanConstructHttpClientFromP12File(): void
    {
        $apiKey = (string) getenv('KB_CR_API_KEY');
        $p12Path = (string) getenv('KB_CR_P12_PATH');

        if ($apiKey === '' || $p12Path === '') {
            self::markTestSkipped('KB_CR_API_KEY and KB_CR_P12_PATH environment variables must be set.');
        }

        $config = ClientRegistrationP12Config::fromFile(
            apiKey: $apiKey,
            p12Path: $p12Path,
            p12Password: getenv('KB_CR_P12_PASSWORD') ?: '',
            environment: Environment::Sandbox,
        );

        self::assertStringContainsString('BEGIN CERTIFICATE', $config->certPem);
        self::assertStringContainsString('PRIVATE KEY', $config->keyPem);

        // Just construct the HTTP client — verifies Guzzle accepts the blob options.
        new ClientRegistrationHttpClient($config);

        self::assertTrue(true);
    }
}
