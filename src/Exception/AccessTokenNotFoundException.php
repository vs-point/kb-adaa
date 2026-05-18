<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * Thrown when there is no access token in storage at all. The caller must obtain one via the
 * OAuth2 authorization flow before any ADAA call can succeed.
 *
 * Extends {@see TokenRefreshFailedException} so existing `catch` blocks targeting the umbrella
 * "your token is unusable, restart the OAuth2 flow" exception continue to work.
 */
final class AccessTokenNotFoundException extends TokenRefreshFailedException
{
}
