<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

class KbAdaaApiException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $httpStatus,
        private readonly string $responseBody,
        private readonly ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }

    /**
     * KB business error code extracted from the standard `{"errors":[{"code":"..."}]}` envelope,
     * if present in the response body. Examples: `INVALID_TOKEN`, `ACCOUNT_NOT_FOUND`, `REQUEST_IS_THROTTLED`.
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
