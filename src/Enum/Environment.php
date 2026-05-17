<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum Environment: string
{
    case Sandbox = 'sandbox';

    case Production = 'production';

    public function getAdaaBaseUri(): string
    {
        return match ($this) {
            self::Sandbox => 'https://api-gateway.kb.cz/sandbox/adaa/v2',
            self::Production => 'https://api-gateway.kb.cz/adaa/v2',
        };
    }

    public function getOAuth2BaseUri(): string
    {
        return match ($this) {
            self::Sandbox => 'https://api-gateway.kb.cz/sandbox/oauth2/v3',
            self::Production => 'https://api-gateway.kb.cz/oauth2/v3',
        };
    }

    public function getClientRegistrationBaseUri(): string
    {
        return match ($this) {
            self::Sandbox => 'https://api-gateway.kb.cz/sandbox/client-registration/v3',
            self::Production => 'https://client-registration.api-gateway.kb.cz/v3',
        };
    }

    /**
     * URL of the OAuth2 authorisation page (where the user is redirected to log in).
     */
    public function getAuthorizationUrl(): string
    {
        return match ($this) {
            self::Sandbox => 'https://api-gateway.kb.cz/sandbox/oauth2-authorization-ui/v3/',
            self::Production => 'https://login.kb.cz/autfe/ssologin',
        };
    }

    /**
     * URL of the SAML-based client registration page (where the user authorises a newly registered application).
     */
    public function getClientRegistrationUiUrl(): string
    {
        return match ($this) {
            self::Sandbox => 'https://api-gateway.kb.cz/sandbox/client-registration-ui/v2/saml/register',
            self::Production => 'https://api-gateway.kb.cz/client-registration-ui/v2/saml/register',
        };
    }
}
