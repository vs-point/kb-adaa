<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\DTO\ClientRegistration\SoftwareStatement;

/**
 * JWT claim decoding lives on {@see SoftwareStatement::fromJwt()} so it can be exercised
 * without touching the HTTP layer.
 */
final class ClientRegistrationServiceTest extends TestCase
{
    public function testFromJwtDecodesStandardAndKbClaims(): void
    {
        $payload = [
            'iss' => 'KB',
            'iat' => 1_700_000_000,
            'exp' => 1_700_000_000 + 365 * 86_400,
            'vendorName' => 'VsPoint',
            'vendorRegistrationNumber' => '12345678',
            'softwareName' => 'kb-adaa demo',
            'softwareId' => 'abcdef0123456789',
            'softwareVersion' => '1.0',
            'redirectUris' => ['https://app.example.org/callback'],
            'grantTypes' => ['authorization_code', 'refresh_token'],
            'responseTypes' => ['code'],
        ];

        $jwt = self::base64UrlEncode('{"alg":"none"}')
            . '.' . self::base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR))
            . '.' . self::base64UrlEncode('signature');

        $statement = SoftwareStatement::fromJwt($jwt);

        self::assertSame($jwt, $statement->token);
        self::assertSame('KB', $statement->claims->iss);
        self::assertSame(1_700_000_000, $statement->claims->iat);
        self::assertSame('VsPoint', $statement->claims->vendorName);
        self::assertSame('kb-adaa demo', $statement->claims->softwareName);
        self::assertSame(['https://app.example.org/callback'], $statement->claims->redirectUris);
        self::assertSame(['authorization_code', 'refresh_token'], $statement->claims->grantTypes);
        self::assertSame(['code'], $statement->claims->responseTypes);
        self::assertFalse($statement->claims->isExpired(now: 1_700_000_001));
    }

    public function testFromJwtRejectsMalformedToken(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('three dot-separated segments');

        SoftwareStatement::fromJwt('not.a.valid.jwt');
    }

    public function testFromJwtDetectsExpiry(): void
    {
        $payload = ['exp' => 1_000_000];
        $jwt = self::base64UrlEncode('{}')
            . '.' . self::base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR))
            . '.' . self::base64UrlEncode('sig');

        $statement = SoftwareStatement::fromJwt($jwt);

        self::assertTrue($statement->claims->isExpired(now: 1_000_001));
        self::assertFalse($statement->claims->isExpired(now: 999_999));
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
