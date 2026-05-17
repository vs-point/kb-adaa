<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Integration;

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
 * Shared sandbox bootstrap for integration tests.
 *
 * Operates in two modes (whichever set of env vars is present):
 *
 *   1. **Bootstrap mode** (preferred for sandbox) — only `KB_ADAA_API_KEY` + `KB_ADAA_OAUTH2_API_KEY`
 *      from developers.kb.cz are required; the test fixture mints a fresh sandbox authorisation code
 *      via {@see SandboxAuthorizationCodeFactory} and exchanges it for tokens at the real OAuth2 endpoint.
 *      Optional overrides: `KB_ADAA_OAUTH2_CLIENT_ID`, `KB_ADAA_OAUTH2_CLIENT_SECRET`,
 *      `KB_ADAA_OAUTH2_REDIRECT_URI`, `KB_ADAA_SANDBOX_USER_ID`.
 *
 *   2. **Pre-issued token mode** — set `KB_ADAA_ACCESS_TOKEN` + `KB_ADAA_REFRESH_TOKEN` explicitly
 *      (e.g. tokens obtained out-of-band). Used when you don't want the suite to hit the sandbox
 *      OAuth2 endpoint each time.
 *
 * Skipped automatically when neither mode is fully configured.
 */
abstract class AbstractIntegrationTest extends TestCase
{
    private const DEFAULT_SANDBOX_CLIENT_ID = 'ExampleClient-6303';

    private const DEFAULT_SANDBOX_CLIENT_SECRET = 'bUfDQ1fMmfaSlZBZXlxBOQ';

    private const DEFAULT_SANDBOX_REDIRECT_URI = 'http://localhost:8888/';

    private const DEFAULT_SANDBOX_USER_ID = 'test';

    protected KbAdaaClient $client;

    /** Cached `accountId` for tests that need one. */
    protected string $accountId;

    protected function setUp(): void
    {
        $apiKey = (string) getenv('KB_ADAA_API_KEY');
        if ($apiKey === '') {
            self::markTestSkipped('KB_ADAA_API_KEY must be set.');
        }

        $oauth2Config = $this->buildOAuth2ConfigFromEnvIfAvailable();
        $token = $this->resolveAccessToken($apiKey, $oauth2Config);

        $this->client = KbAdaaClient::create(
            config: new KbAdaaConfig(apiKey: $apiKey, environment: Environment::Sandbox),
            tokenStorage: new InMemoryTokenStorage($token),
            oauth2Config: $oauth2Config,
        );

        $accountIdEnv = (string) getenv('KB_ADAA_ACCOUNT_ID');
        if ($accountIdEnv !== '') {
            $this->accountId = $accountIdEnv;
        } else {
            $accounts = $this->client->accounts->list();
            if ($accounts === []) {
                self::markTestSkipped('No accounts available in sandbox for this client.');
            }
            $first = $accounts[0]->accountId;
            self::assertIsString($first);
            $this->accountId = $first;
        }
    }

    private function buildOAuth2ConfigFromEnvIfAvailable(): ?OAuth2Config
    {
        $apiKey = (string) getenv('KB_ADAA_OAUTH2_API_KEY');
        if ($apiKey === '') {
            return null;
        }

        $clientId = (string) (getenv('KB_ADAA_OAUTH2_CLIENT_ID') ?: self::DEFAULT_SANDBOX_CLIENT_ID);
        $clientSecret = (string) (getenv('KB_ADAA_OAUTH2_CLIENT_SECRET') ?: self::DEFAULT_SANDBOX_CLIENT_SECRET);
        $redirectUri = (string) (getenv('KB_ADAA_OAUTH2_REDIRECT_URI') ?: self::DEFAULT_SANDBOX_REDIRECT_URI);

        return new OAuth2Config(
            apiKey: $apiKey,
            clientId: $clientId,
            clientSecret: $clientSecret,
            redirectUri: $redirectUri,
            environment: Environment::Sandbox,
        );
    }

    private function resolveAccessToken(string $apiKey, ?OAuth2Config $oauth2Config): AccessToken
    {
        $accessTokenEnv = (string) getenv('KB_ADAA_ACCESS_TOKEN');
        $refreshTokenEnv = (string) getenv('KB_ADAA_REFRESH_TOKEN');

        if ($accessTokenEnv !== '' && $refreshTokenEnv !== '') {
            $expiresAtEnv = getenv('KB_ADAA_ACCESS_TOKEN_EXPIRES_AT');
            $expiresAt = is_string($expiresAtEnv) && ctype_digit($expiresAtEnv)
                ? (int) $expiresAtEnv
                : time() + 180;

            return new AccessToken(
                accessToken: $accessTokenEnv,
                refreshToken: $refreshTokenEnv,
                expiresAt: $expiresAt,
                scope: (string) (getenv('KB_ADAA_SCOPE') ?: 'adaa'),
            );
        }

        if ($oauth2Config === null) {
            self::markTestSkipped(
                'Need either (KB_ADAA_ACCESS_TOKEN + KB_ADAA_REFRESH_TOKEN) '
                . 'or KB_ADAA_OAUTH2_API_KEY (to bootstrap a sandbox token).',
            );
        }

        // Bootstrap a fresh sandbox token via the sandbox UI's JS algorithm.
        $bootstrapClient = KbAdaaClient::create(
            config: new KbAdaaConfig(apiKey: $apiKey, environment: Environment::Sandbox),
            tokenStorage: new InMemoryTokenStorage(),
            oauth2Config: $oauth2Config,
        );

        $userId = (string) (getenv('KB_ADAA_SANDBOX_USER_ID') ?: self::DEFAULT_SANDBOX_USER_ID);
        $code = (new SandboxAuthorizationCodeFactory())->generate($userId, [Scope::Adaa]);

        $token = $bootstrapClient->oauth2?->exchangeAuthorizationCodeForToken($code);
        self::assertNotNull($token);

        return $token;
    }
}
