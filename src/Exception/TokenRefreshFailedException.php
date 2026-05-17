<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * Thrown when the auto-refresh mechanism failed to obtain a new access token from the stored refresh token.
 * Typically means the refresh token expired (12 months) and the user must reauthorise via the OAuth2 UI.
 */
final class TokenRefreshFailedException extends KbAdaaApiException
{
}
