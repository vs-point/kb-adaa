<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Config;

use VsPoint\KbAdaa\Enum\Environment;

/**
 * Configuration for the OAuth2 token endpoint.
 *
 * Authentication on the wire: `apiKey` header + `client_id` + `client_secret` in the form body.
 *
 * `redirectUri` must match the value registered with the application and is sent on every
 * token request — KB requires it even on `refresh_token` grants (it's a KB-specific quirk; the
 * OAuth2 spec only mandates it on `authorization_code`).
 */
interface OAuth2ConfigInterface
{
    public function getApiKey(): string;

    public function getClientId(): string;

    public function getClientSecret(): string;

    public function getRedirectUri(): string;

    public function getEnvironment(): Environment;
}
