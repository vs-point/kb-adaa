<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Config;

use VsPoint\KbAdaa\Enum\Environment;

/**
 * Configuration for the Client Registration API (issuing software statements).
 *
 * Authentication on the wire: `apiKey` header + **mTLS** with a qualified certificate (I.CA or PostSignum).
 */
interface ClientRegistrationConfigInterface
{
    public function getApiKey(): string;

    public function getEnvironment(): Environment;

    /**
     * Returns Guzzle client options for mTLS authentication (cert + key).
     *
     * File-based config returns ['cert' => ..., 'ssl_key' => ...].
     * Inline config returns ['curl' => [CURLOPT_SSLCERT_BLOB => ..., ...]].
     *
     * @return array<string, mixed>
     */
    public function getGuzzleCertOptions(): array;
}
