<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Config;

use VsPoint\KbAdaa\Enum\Environment;

final readonly class KbAdaaConfig implements KbAdaaConfigInterface
{
    /**
     * @param string      $apiKey      ADAA-specific apiKey from developers.kb.cz portal (separate from OAuth2/ClientRegistration keys)
     * @param Environment $environment Sandbox or Production
     */
    public function __construct(
        public string $apiKey,
        public Environment $environment = Environment::Sandbox,
    ) {
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getEnvironment(): Environment
    {
        return $this->environment;
    }
}
