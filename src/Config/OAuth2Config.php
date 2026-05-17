<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Config;

use VsPoint\KbAdaa\Enum\Environment;

final readonly class OAuth2Config implements OAuth2ConfigInterface
{
    /**
     * @param string      $apiKey       OAuth2-specific apiKey from developers.kb.cz portal
     * @param string      $clientId     OAuth2 client_id obtained from application registration
     * @param string      $clientSecret OAuth2 client_secret obtained from application registration
     * @param string      $redirectUri  OAuth2 callback URI registered with the application —
     *                                  sent on every token request (KB requires it even on refresh)
     * @param Environment $environment  Sandbox or Production
     */
    public function __construct(
        public string $apiKey,
        public string $clientId,
        public string $clientSecret,
        public string $redirectUri,
        public Environment $environment = Environment::Sandbox,
    ) {
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getClientSecret(): string
    {
        return $this->clientSecret;
    }

    public function getRedirectUri(): string
    {
        return $this->redirectUri;
    }

    public function getEnvironment(): Environment
    {
        return $this->environment;
    }
}
