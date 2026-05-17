<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Sandbox;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\Enum\Scope;
use VsPoint\KbAdaa\Sandbox\SandboxAuthorizationCodeFactory;

final class SandboxAuthorizationCodeFactoryTest extends TestCase
{
    private SandboxAuthorizationCodeFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new SandboxAuthorizationCodeFactory();
    }

    public function testGeneratesCodeWithExpectedShape(): void
    {
        $code = $this->factory->generate('test', [Scope::Adaa]);

        // Must be base64 without `=` padding (per sandbox JS algorithm).
        self::assertStringEndsNotWith('=', $code);
        self::assertMatchesRegularExpression('/^[A-Za-z0-9+\/]+$/', $code);

        // Decoding (after re-padding) must yield the original JSON.
        $payload = json_decode(base64_decode($this->repad($code), true), associative: true);
        self::assertSame(['userId' => 'test', 'scopes' => ['adaa']], $payload);
    }

    public function testEncodesAllRequestedScopes(): void
    {
        $code = $this->factory->generate('Klient 1', [Scope::Adaa, Scope::CardData, Scope::Bpisp]);

        $payload = json_decode(base64_decode($this->repad($code), true), associative: true);
        self::assertSame(['adaa', 'card_data', 'bpisp'], $payload['scopes']);
        self::assertSame('Klient 1', $payload['userId']);
    }

    public function testGeneratedCodeIsDeterministic(): void
    {
        $a = $this->factory->generate('test', [Scope::Adaa]);
        $b = $this->factory->generate('test', [Scope::Adaa]);

        self::assertSame($a, $b);
    }

    public function testRejectsEmptyUserId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->factory->generate('', [Scope::Adaa]);
    }

    public function testRejectsEmptyScopes(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->factory->generate('test', []);
    }

    /**
     * Canary test — opt-in. Fetches the live sandbox JS and verifies that the algorithm
     * we replicate (JSON({userId, scopes}) → btoa → strip `=`) is still what KB uses.
     *
     * If KB ever changes the algorithm, this test fails loudly so we know to update the factory.
     *
     * Enable by setting `KB_ADAA_SANDBOX_CANARY=1`. Skipped by default to avoid making CI
     * depend on KB infra availability.
     */
    public function testSandboxJavascriptStillImplementsKnownAlgorithm(): void
    {
        if (getenv('KB_ADAA_SANDBOX_CANARY') !== '1') {
            self::markTestSkipped('Set KB_ADAA_SANDBOX_CANARY=1 to enable the live canary.');
        }

        $js = @file_get_contents('https://api-gateway.kb.cz/sandbox/oauth2-authorization-ui/v3/js/main.js');
        if ($js === false) {
            self::markTestSkipped('Cannot fetch sandbox JS — KB infra unreachable.');
        }

        foreach (['userId', 'scopes', 'JSON.stringify', 'btoa', "'code='", '[=]+$'] as $needle) {
            self::assertStringContainsString(
                $needle,
                $js,
                sprintf('Sandbox JS no longer contains expected token "%s" — algorithm may have changed.', $needle),
            );
        }
    }

    private function repad(string $base64NoPadding): string
    {
        $padding = strlen($base64NoPadding) % 4;

        return $padding === 0 ? $base64NoPadding : $base64NoPadding . str_repeat('=', 4 - $padding);
    }
}
