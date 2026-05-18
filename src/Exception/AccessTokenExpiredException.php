<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * Thrown when the stored access token is expired and no {@see \VsPoint\KbAdaa\Service\OAuth2Service}
 * is wired into the HTTP client to refresh it automatically. The caller must either configure an
 * OAuth2Service for auto-refresh or refresh the token manually before retrying.
 *
 * Extends {@see TokenRefreshFailedException} so existing `catch` blocks targeting the umbrella
 * "your token is unusable, restart the OAuth2 flow" exception continue to work.
 */
final class AccessTokenExpiredException extends TokenRefreshFailedException
{
}
