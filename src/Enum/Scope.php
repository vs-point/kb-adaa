<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum Scope: string
{
    case Adaa = 'adaa';

    case CardData = 'card_data';

    case Bpisp = 'bpisp';
}
