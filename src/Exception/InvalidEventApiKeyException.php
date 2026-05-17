<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * Thrown by the Event API receiver when KB's `x-api-key` header doesn't match the value
 * registered with the subscription. The controller should respond with HTTP 401.
 */
final class InvalidEventApiKeyException extends \RuntimeException
{
}
