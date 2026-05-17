<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\EventSubscription;

use Symfony\Component\Serializer\Attribute\SerializedName;
use VsPoint\KbAdaa\Enum\SubscriptionStatus;

final readonly class EventSubscription
{
    public function __construct(
        #[SerializedName('subscriptionId')]
        public ?string $subscriptionId = null,
        #[SerializedName('status')]
        public ?SubscriptionStatus $status = null,
        #[SerializedName('eventApiUrl')]
        public ?string $eventApiUrl = null,
    ) {
    }
}
