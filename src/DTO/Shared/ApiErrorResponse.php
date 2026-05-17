<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\DTO\Shared;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Standard KB error envelope: `{ "errors": [ {code, message, ...}, ... ] }`.
 */
final readonly class ApiErrorResponse
{
    /**
     * @param ApiError[] $errors
     */
    public function __construct(
        #[SerializedName('errors')]
        public array $errors = [],
    ) {
    }

    public function getFirstCode(): ?string
    {
        return $this->errors[0]->code ?? null;
    }

    public function getFirstMessage(): ?string
    {
        return $this->errors[0]->message ?? null;
    }
}
