<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\EventSubscription;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Body for `POST /accounts/{accountId}/transactions/event-subscriptions`.
 *
 * The `eventApiUrl` must point to a publicly reachable HTTPS endpoint implementing the Event API
 * ({@see \VsPoint\KbAdaa\EventApi\EventApiHandler} provides a server-side helper).
 *
 * KB calls your endpoint from IP addresses **194.50.202.179** and **194.50.226.179** — allowlist them.
 */
final readonly class CreateSubscriptionPayload
{
    public function __construct(
        #[SerializedName('eventApiUrl')]
        public string $eventApiUrl,
        /**
         * Shared secret used as the `x-api-key` header value on every KB-to-you callback.
         */
        #[SerializedName('eventApiKey')]
        public string $eventApiKey,
    ) {
    }
}
