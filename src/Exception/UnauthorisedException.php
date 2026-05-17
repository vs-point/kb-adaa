<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/** HTTP 401 — invalid/missing apiKey, certificate or access token. */
class UnauthorisedException extends KbAdaaApiException
{
}
