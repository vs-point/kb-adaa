<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum ApplicationType: string
{
    case Web = 'web';

    case Native = 'native';
}
