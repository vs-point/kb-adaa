<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Serializer;

use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Wraps Symfony's {@see BackedEnumNormalizer} with **forward-compatible** denormalization:
 * unknown wire values do not throw — they decode to `null` instead. Forward serialization
 * (PHP enum → wire string) is delegated unchanged.
 *
 * Necessary because KB sometimes returns enum values that aren't yet documented (e.g. a `PNG`
 * transaction status observed in sandbox that isn't in the v2 wiki). Without this wrapper a single
 * unknown value would crash the entire response parsing.
 *
 * To opt into strict mode for a specific field, set the context option
 * `BackedEnumNormalizer::ALLOW_INVALID_VALUES => false`.
 */
final class TolerantBackedEnumNormalizer implements NormalizerInterface, DenormalizerInterface
{
    private const ALLOW_INVALID_KEY = self::class . ':strict';

    private BackedEnumNormalizer $inner;

    public function __construct()
    {
        $this->inner = new BackedEnumNormalizer();
    }

    public function normalize(mixed $object, ?string $format = null, array $context = []): int|string
    {
        /** @var int|string $result */
        $result = $this->inner->normalize($object, $format, $context);

        return $result;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $this->inner->supportsNormalization($data, $format, $context);
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (($context[self::ALLOW_INVALID_KEY] ?? true) === false) {
            return $this->inner->denormalize($data, $type, $format, $context);
        }

        try {
            return $this->inner->denormalize($data, $type, $format, $context);
        } catch (NotNormalizableValueException) {
            // Unknown wire value — caller code that types the property as `?Enum` will see null.
            // Symfony's BackedEnumNormalizer catches PHP's ValueError and rethrows it as
            // NotNormalizableValueException, so that's the type we catch here.
            return null;
        }
    }

    public function supportsDenormalization(
        mixed $data,
        string $type,
        ?string $format = null,
        array $context = []
    ): bool {
        return $this->inner->supportsDenormalization($data, $type, $format, $context);
    }

    public function getSupportedTypes(?string $format): array
    {
        return $this->inner->getSupportedTypes($format);
    }
}
