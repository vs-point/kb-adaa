<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum TransactionType: string
{
    case Domestic = 'DOMESTIC';

    case Foreign = 'FOREIGN';

    case Fee = 'FEE';

    case Cash = 'CASH';

    case Card = 'CARD';

    case Other = 'OTHER';
}
