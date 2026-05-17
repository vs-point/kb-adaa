<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Token;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\Token\AccessToken;

final class AccessTokenTest extends TestCase
{
    public function testNotExpiredWithFutureExpiry(): void
    {
        $token = $this->token(expiresAt: 1_000_500);

        self::assertFalse($token->isExpired(now: 1_000_000));
    }

    public function testTreatsTokenAsExpiredWithinSkewWindow(): void
    {
        $token = $this->token(expiresAt: 1_000_020);

        self::assertTrue($token->isExpired(now: 1_000_000, skewSeconds: 30));
    }

    public function testWithRefreshedAccessKeepsOldRefreshTokenIfNoneProvided(): void
    {
        $token = $this->token();

        $next = $token->withRefreshedAccess(accessToken: 'NEW', expiresAt: 9_999_999);

        self::assertSame('NEW', $next->accessToken);
        self::assertSame($token->refreshToken, $next->refreshToken);
        self::assertSame(9_999_999, $next->expiresAt);
    }

    public function testWithRefreshedAccessRotatesRefreshTokenWhenProvided(): void
    {
        $token = $this->token();

        $next = $token->withRefreshedAccess(
            accessToken: 'NEW',
            expiresAt: 9_999_999,
            newRefreshToken: 'ROTATED',
            scope: 'adaa card_data',
        );

        self::assertSame('ROTATED', $next->refreshToken);
        self::assertSame('adaa card_data', $next->scope);
    }

    private function token(int $expiresAt = 1_000_000): AccessToken
    {
        return new AccessToken(
            accessToken: 'AT',
            refreshToken: 'RT',
            expiresAt: $expiresAt,
            scope: 'adaa',
        );
    }
}
