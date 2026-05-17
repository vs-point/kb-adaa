<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Http;

use Ramsey\Uuid\Uuid;

/**
 * Generates `x-correlation-id` header values (UUID v4 by KB spec).
 *
 * Wrapped in a class so tests can swap in a deterministic generator.
 */
final class CorrelationIdGenerator
{
    public function generate(): string
    {
        return Uuid::uuid4()->toString();
    }
}
