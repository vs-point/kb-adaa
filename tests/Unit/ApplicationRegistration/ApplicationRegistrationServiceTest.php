<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\ApplicationRegistration;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\DTO\ApplicationRegistration\RegistrationRequest;
use VsPoint\KbAdaa\Enum\Environment;
use VsPoint\KbAdaa\Enum\Scope;
use VsPoint\KbAdaa\Exception\ApplicationRegistrationDecryptionException;
use VsPoint\KbAdaa\KbAdaaClient;
use VsPoint\KbAdaa\Service\ApplicationRegistration\ApplicationRegistrationService;

final class ApplicationRegistrationServiceTest extends TestCase
{
    private ApplicationRegistrationService $service;

    protected function setUp(): void
    {
        $this->service = new ApplicationRegistrationService(KbAdaaClient::createSerializer());
    }

    public function testGenerateEncryptionKeyHas32RawBytes(): void
    {
        $base64 = $this->service->generateEncryptionKey();
        $raw = base64_decode($base64, true);

        self::assertNotFalse($raw);
        self::assertSame(32, strlen($raw));
    }

    public function testBuildRedirectUrlEncodesPayload(): void
    {
        $request = new RegistrationRequest(
            clientName: 'Demo',
            clientNameEn: 'Demo',
            redirectUris: ['https://app.example.org/callback'],
            scope: [Scope::Adaa],
            encryptionKey: 'AAAA',
            softwareStatement: 'jwt.jwt.jwt',
        );

        $url = $this->service->buildRedirectUrl(Environment::Sandbox, $request);

        self::assertStringStartsWith(
            'https://api-gateway.kb.cz/sandbox/client-registration-ui/v2/saml/register?registrationRequest=',
            $url,
        );

        $payload = self::extractQueryParam($url, 'registrationRequest');
        $decoded = json_decode(base64_decode($payload, true), true);

        self::assertIsArray($decoded);
        self::assertSame('Demo', $decoded['clientName']);
        self::assertSame(['adaa'], $decoded['scope']);
        self::assertSame(['https://app.example.org/callback'], $decoded['redirectUris']);
    }

    public function testRoundtripDecryptsKbStyleEncryptedResponse(): void
    {
        $key = $this->service->generateEncryptionKey();
        $rawKey = base64_decode($key, true);
        self::assertNotFalse($rawKey);

        $iv = random_bytes(12); // any IV will do; we treat it as KB's "salt"

        $plaintext = json_encode([
            'client_id' => 'demo-1234',
            'client_secret' => 'shh',
            'client_name' => 'Demo',
            'scopes' => ['adaa'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_method' => 'client_secret_post',
            'client_id_issued_at' => 1_700_000_000,
        ], JSON_THROW_ON_ERROR);

        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $rawKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );
        self::assertNotFalse($ciphertext);
        self::assertSame(16, strlen($tag));

        $base64UrlEncode = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        $response = $this->service->decryptResponse(
            base64Salt: $base64UrlEncode($iv),
            base64EncryptedData: $base64UrlEncode($ciphertext . $tag),
            base64EncryptionKey: $key,
        );

        self::assertSame('demo-1234', $response->clientId);
        self::assertSame('shh', $response->clientSecret);
        self::assertSame(['adaa'], $response->scopes);
        self::assertSame(1_700_000_000, $response->clientIdIssuedAt);
    }

    public function testWrongKeyThrows(): void
    {
        $key = $this->service->generateEncryptionKey();
        $wrongKey = $this->service->generateEncryptionKey();
        $rawKey = base64_decode($key, true);
        self::assertNotFalse($rawKey);

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt('{"client_id":"x","client_secret":"y"}', 'aes-256-gcm', $rawKey, OPENSSL_RAW_DATA, $iv, $tag);
        self::assertNotFalse($ciphertext);

        $base64UrlEncode = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        $this->expectException(ApplicationRegistrationDecryptionException::class);

        $this->service->decryptResponse(
            base64Salt: $base64UrlEncode($iv),
            base64EncryptedData: $base64UrlEncode($ciphertext . $tag),
            base64EncryptionKey: $wrongKey,
        );
    }

    public function testRejectsKeyOfWrongLength(): void
    {
        $this->expectException(ApplicationRegistrationDecryptionException::class);

        $this->service->decryptResponse(
            base64Salt: base64_encode('iviviviviv'),
            base64EncryptedData: base64_encode(str_repeat('x', 32)),
            base64EncryptionKey: base64_encode('short'),
        );
    }

    private static function extractQueryParam(string $url, string $param): string
    {
        $query = parse_url($url, PHP_URL_QUERY);
        self::assertIsString($query);

        parse_str($query, $params);
        self::assertArrayHasKey($param, $params);
        self::assertIsString($params[$param]);

        return $params[$param];
    }
}
