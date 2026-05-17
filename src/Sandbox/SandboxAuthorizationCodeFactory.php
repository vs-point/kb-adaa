<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Sandbox;

use VsPoint\KbAdaa\Enum\Scope;

/**
 * Reproduces the **sandbox-only** authorization-code generator implemented by
 * the JavaScript at `https://api-gateway.kb.cz/sandbox/oauth2-authorization-ui/v3/js/main.js`.
 *
 * The sandbox UI doesn't actually authenticate anyone — it takes a user-supplied "client name"
 * and produces a base64-encoded JSON payload `{"userId":"...","scopes":[...]}` (no `=` padding)
 * as the OAuth2 `code`. The sandbox token endpoint accepts this code in the standard authorization-code grant.
 *
 * Calling this factory + {@see \VsPoint\KbAdaa\Service\OAuth2Service::exchangeAuthorizationCode()}
 * is the headless equivalent of opening a browser, typing a name into the sandbox UI, and clicking
 * "Generate authorization code". Use it to bootstrap integration tests without manual UI interaction.
 *
 * **WARNING — Sandbox only.** Production OAuth2 requires a real KB-klient login via
 * `https://login.kb.cz/autfe/ssologin`. This factory is rejected by the production token endpoint.
 */
final class SandboxAuthorizationCodeFactory
{
    /**
     * Mints a sandbox authorization code for the given pseudo-user and scope list.
     *
     * @param string  $userId Any non-empty string — sandbox accepts whatever. Typical values: `test`, `Klient 1`.
     * @param Scope[] $scopes Requested scopes (e.g. `[Scope::Adaa, Scope::CardData]`).
     */
    public function generate(string $userId, array $scopes): string
    {
        if ($userId === '') {
            throw new \InvalidArgumentException('userId must be a non-empty string.');
        }

        if ($scopes === []) {
            throw new \InvalidArgumentException('At least one scope must be provided.');
        }

        $payload = json_encode(
            [
                'userId' => $userId,
                'scopes' => array_map(static fn (Scope $s): string => $s->value, $scopes),
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        );

        // Matches the JS: btoa(authCode).replace(new RegExp("[=]+$"), "")
        return rtrim(base64_encode($payload), '=');
    }
}
