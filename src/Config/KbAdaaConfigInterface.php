<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Config;

use VsPoint\KbAdaa\Enum\Environment;

/**
 * Configuration for runtime ADAA calls (accounts, balances, transactions, statements, event-subscriptions).
 *
 * Authentication on the wire: `apiKey` header + `Authorization: Bearer <access_token>`.
 * The access token is obtained separately via OAuth2 (see {@see OAuth2ConfigInterface}).
 */
interface KbAdaaConfigInterface
{
    public function getApiKey(): string;

    public function getEnvironment(): Environment;
}
