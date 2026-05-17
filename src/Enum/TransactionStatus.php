<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum TransactionStatus: string
{
    /** Zaúčtováno. */
    case Booked = 'BOOK';

    /** Čekající / blokace. */
    case Pending = 'PDNG';
}
