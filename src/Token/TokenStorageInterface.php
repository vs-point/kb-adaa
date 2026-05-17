<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Token;

/**
 * Persists a single OAuth2 token pair for the KB client the API instance is talking to.
 *
 * Multi-user integrations are expected to instantiate one client (and one storage) per user.
 * The storage itself is intentionally not keyed — callers wrap/key it themselves.
 */
interface TokenStorageInterface
{
    public function load(): ?AccessToken;

    public function save(AccessToken $token): void;

    public function clear(): void;
}
