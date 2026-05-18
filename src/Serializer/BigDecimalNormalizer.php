<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Serializer;

use Brick\Math\BigDecimal;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class BigDecimalNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public function normalize(mixed $data, ?string $format = null, array $context = []): string
    {
        assert($data instanceof BigDecimal);

        return (string) $data;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof BigDecimal;
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): BigDecimal
    {
        if (is_int($data) || is_string($data)) {
            return BigDecimal::of($data);
        }

        if (is_float($data)) {
            // PHP's json_decode returns JSON numbers as floats. Cast to string via PHP's
            // shortest-roundtrip representation rather than letting brick/math convert the
            // float directly. Precision is bounded by IEEE 754 (~15-17 significant digits) —
            // enough for typical 2-decimal banking amounts, NOT for high-precision finance.
            // Upstream JSON producer should send monetary values as JSON strings to avoid this.
            return BigDecimal::of((string) $data);
        }

        throw new \UnexpectedValueException(sprintf(
            'BigDecimalNormalizer expected int|string|float, got %s.',
            get_debug_type($data),
        ));
    }

    public function supportsDenormalization(
        mixed $data,
        string $type,
        ?string $format = null,
        array $context = []
    ): bool {
        return $type === BigDecimal::class;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            BigDecimal::class => true,
        ];
    }
}
