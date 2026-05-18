<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * Umbrella exception for any access-token problem that requires user action — i.e. the stored token
 * cannot be used and the caller cannot transparently recover. Thrown directly when an actual
 * refresh request to the OAuth2 endpoint failed (most often: refresh token expired after 12 months,
 * user must reauthorise via the OAuth2 UI).
 *
 * Two more specific subclasses cover related but distinct conditions:
 * - {@see AccessTokenNotFoundException} — TokenStorage was empty, no OAuth2 flow has been performed.
 * - {@see AccessTokenExpiredException}  — token is expired and no OAuth2Service is wired to refresh.
 *
 * Catching this base class covers all three.
 */
class TokenRefreshFailedException extends KbAdaaApiException
{
}
