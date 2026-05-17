<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Token;

/**
 * Process-local token storage. Suitable for short-lived CLI jobs, tests and demos.
 *
 * **Not** suitable for production web requests — the token won't survive the request boundary.
 * Plug in your own implementation (DB, Redis, encrypted file, secrets manager) backed by {@see TokenStorageInterface}.
 */
final class InMemoryTokenStorage implements TokenStorageInterface
{
    public function __construct(
        private ?AccessToken $token = null
    ) {
    }

    public function load(): ?AccessToken
    {
        return $this->token;
    }

    public function save(AccessToken $token): void
    {
        $this->token = $token;
    }

    public function clear(): void
    {
        $this->token = null;
    }
}
