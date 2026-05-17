<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Enum;

enum GrantType: string
{
    case AuthorizationCode = 'authorization_code';

    case RefreshToken = 'refresh_token';
}
