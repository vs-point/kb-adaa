<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum SubscriptionStatus: string
{
    case Active = 'ACTIVE';

    case Suspended = 'SUSPENDED';

    case Stopped = 'STOPPED';
}
