<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service\Adaa;

use VsPoint\KbAdaa\DTO\EventSubscription\CreateSubscriptionPayload;
use VsPoint\KbAdaa\DTO\EventSubscription\EventSubscription;
use VsPoint\KbAdaa\Service\AbstractApiService;

/**
 * `/accounts/{accountId}/transactions/event-subscriptions` — manage webhook subscriptions for transaction events.
 */
final class EventSubscriptionsService extends AbstractApiService
{
    public function create(string $accountId, CreateSubscriptionPayload $payload): EventSubscription
    {
        return $this->doPost(
            sprintf('accounts/%s/transactions/event-subscriptions', rawurlencode($accountId)),
            $payload,
            EventSubscription::class,
        );
    }

    public function get(string $accountId, string $subscriptionId): EventSubscription
    {
        return $this->doGet(
            sprintf(
                'accounts/%s/transactions/event-subscriptions/%s',
                rawurlencode($accountId),
                rawurlencode($subscriptionId),
            ),
            EventSubscription::class,
        );
    }

    public function delete(string $accountId, string $subscriptionId): void
    {
        $this->doDelete(sprintf(
            'accounts/%s/transactions/event-subscriptions/%s',
            rawurlencode($accountId),
            rawurlencode($subscriptionId),
        ));
    }
}
