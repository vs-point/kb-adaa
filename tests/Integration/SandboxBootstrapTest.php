<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Integration;

use GuzzleHttp\Exception\ConnectException;
use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\Config\KbAdaaConfig;
use VsPoint\KbAdaa\Config\OAuth2Config;
use VsPoint\KbAdaa\Enum\Environment;
use VsPoint\KbAdaa\Enum\Scope;
use VsPoint\KbAdaa\KbAdaaClient;
use VsPoint\KbAdaa\Sandbox\SandboxAuthorizationCodeFactory;
use VsPoint\KbAdaa\Token\AccessToken;
use VsPoint\KbAdaa\Token\InMemoryTokenStorage;

/**
 * Headless end-to-end sandbox bootstrap — no browser, no manual click-through.
 *
 * Mints a sandbox authorization code locally (reproducing the sandbox UI's JS algorithm),
 * exchanges it at the real `/sandbox/oauth2/v3/access_token` endpoint, then calls the real
 * `/sandbox/adaa/v2/accounts` endpoint.
 *
 * Required env vars (test is skipped otherwise):
 *   KB_ADAA_API_KEY          — ADAA apiKey from developers.kb.cz (sandbox)
 *   KB_ADAA_OAUTH2_API_KEY   — OAuth2 apiKey from developers.kb.cz (sandbox)
 *
 * Optional env vars (KB-documented sandbox defaults are used if unset):
 *   KB_ADAA_SANDBOX_CLIENT_ID      — default `ExampleClient-6303`
 *   KB_ADAA_SANDBOX_CLIENT_SECRET  — default `bUfDQ1fMmfaSlZBZXlxBOQ`
 *   KB_ADAA_SANDBOX_REDIRECT_URI   — default `http://localhost:8888/`
 *   KB_ADAA_SANDBOX_USER_ID        — default `test`
 */
final class SandboxBootstrapTest extends TestCase
{
    private const DEFAULT_CLIENT_ID = 'ExampleClient-6303';

    private const DEFAULT_CLIENT_SECRET = 'bUfDQ1fMmfaSlZBZXlxBOQ';

    private const DEFAULT_REDIRECT_URI = 'http://localhost:8888/';

    private const DEFAULT_USER_ID = 'test';

    private string $adaaApiKey;

    private string $oauth2ApiKey;

    private string $clientId;

    private string $clientSecret;

    private string $redirectUri;

    private string $userId;

    protected function setUp(): void
    {
        $this->adaaApiKey = (string) getenv('KB_ADAA_API_KEY');
        $this->oauth2ApiKey = (string) getenv('KB_ADAA_OAUTH2_API_KEY');

        if ($this->adaaApiKey === '' || $this->oauth2ApiKey === '') {
            self::markTestSkipped('KB_ADAA_API_KEY and KB_ADAA_OAUTH2_API_KEY must be set.');
        }

        $this->clientId = (string) (getenv('KB_ADAA_SANDBOX_CLIENT_ID') ?: self::DEFAULT_CLIENT_ID);
        $this->clientSecret = (string) (getenv('KB_ADAA_SANDBOX_CLIENT_SECRET') ?: self::DEFAULT_CLIENT_SECRET);
        $this->redirectUri = (string) (getenv('KB_ADAA_SANDBOX_REDIRECT_URI') ?: self::DEFAULT_REDIRECT_URI);
        $this->userId = (string) (getenv('KB_ADAA_SANDBOX_USER_ID') ?: self::DEFAULT_USER_ID);
    }

    public function testEndToEndBootstrapAndListAccounts(): void
    {
        $client = $this->buildClient(new InMemoryTokenStorage());

        $token = $this->bootstrapToken($client);
        self::assertNotEmpty($token->accessToken);
        self::assertNotEmpty($token->refreshToken);
        self::assertGreaterThan(time(), $token->expiresAt);

        // Re-create the client with the freshly bootstrapped token so ADAA calls find it.
        $client = $this->buildClient(new InMemoryTokenStorage($token));

        try {
            $accounts = $client->accounts->list();
        } catch (ConnectException) {
            self::markTestSkipped('KB sandbox unreachable for ADAA call.');
        }

        self::assertNotEmpty($accounts, 'Sandbox should return at least one demo account.');
        self::assertNotNull($accounts[0]->accountId);
        self::assertNotNull($accounts[0]->iban);
        self::assertMatchesRegularExpression('/^CZ\d{2}/', $accounts[0]->iban);
    }

    public function testRefreshFlowReturnsNewAccessToken(): void
    {
        $client = $this->buildClient(new InMemoryTokenStorage());

        $original = $this->bootstrapToken($client);

        try {
            $refreshed = $client->oauth2?->refresh($original->refreshToken);
        } catch (ConnectException) {
            self::markTestSkipped('KB sandbox unreachable for refresh.');
        }

        self::assertNotNull($refreshed);
        self::assertNotEmpty($refreshed->accessToken);
        self::assertGreaterThan(0, $refreshed->expiresIn);
    }

    private function buildClient(InMemoryTokenStorage $storage): KbAdaaClient
    {
        return KbAdaaClient::create(
            config: new KbAdaaConfig(apiKey: $this->adaaApiKey, environment: Environment::Sandbox),
            tokenStorage: $storage,
            oauth2Config: new OAuth2Config(
                apiKey: $this->oauth2ApiKey,
                clientId: $this->clientId,
                clientSecret: $this->clientSecret,
                redirectUri: $this->redirectUri,
                environment: Environment::Sandbox,
            ),
        );
    }

    private function bootstrapToken(KbAdaaClient $client): AccessToken
    {
        $code = (new SandboxAuthorizationCodeFactory())->generate($this->userId, [Scope::Adaa]);

        try {
            // KbAdaaApiException (e.g. invalid apiKey, rotated demo client_secret) intentionally bubbles up
            // as a real failure — those signal that the integration is broken, not that infra is down.
            $token = $client->oauth2?->exchangeAuthorizationCodeForToken(code: $code);
        } catch (ConnectException) {
            self::markTestSkipped('KB sandbox unreachable for token exchange.');
        }

        self::assertNotNull($token);

        return $token;
    }
}
