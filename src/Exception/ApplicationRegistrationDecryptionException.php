<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Exception;

/**
 * Thrown when the AES-256-GCM decryption of the registration callback payload fails
 * (wrong key, corrupted ciphertext, missing/invalid auth tag).
 */
final class ApplicationRegistrationDecryptionException extends \RuntimeException
{
}
