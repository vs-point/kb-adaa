<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum CreditDebitIndicator: string
{
    case Credit = 'CREDIT';

    case Debit = 'DEBIT';
}
