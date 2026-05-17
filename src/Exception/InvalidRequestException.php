<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/** HTTP 400 — invalid request parameters (e.g. invalid date range, malformed accountId). */
class InvalidRequestException extends KbAdaaApiException
{
}
