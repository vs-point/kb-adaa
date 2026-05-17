<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\EventApi;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Body KB POSTs to your `/subscriptions/{subscriptionId}/events` endpoint.
 *
 * Currently the only field is `eventCount` — the number of new events since the last delivery.
 * The real data is then pulled by you via the regular ADAA transactions endpoint.
 */
final readonly class EventPayload
{
    public function __construct(
        #[SerializedName('eventCount')]
        public int $eventCount,
    ) {
    }
}
