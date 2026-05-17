<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum BalanceType: string
{
    /** Účetní zůstatek (closing available balance). */
    case ClosingAvailable = 'CLOSING_AVAILABLE';

    /** Disponibilní zůstatek (previously closed book balance). */
    case PreviouslyClosedBook = 'PREVIOUSLY_CLOSED_BOOK';
}
