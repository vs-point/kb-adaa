# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`vs-point/kb-adaa` — standalone PHP library for the [Komerční banka Account Direct Access API v2](https://developers.kb.cz/service/AccountDirectAccessAPI-v2). Modelled after `vs-point/rb-premium` but covers a substantially larger surface area: ADAA has **5 distinct layers** (runtime ADAA, OAuth2, Client Registration mTLS, Application Registration AES-GCM, Event API receiver) while RB Premium is single-layer mTLS.

**No Symfony DI** — plain PHP library. Symfony Serializer is used directly and configured via a static factory `KbAdaaClient::createSerializer()`. Users wire it through YAML if they want DI.

## Development Commands

**`composer` není na hostu nainstalovaný — všechno přes Docker.**

```bash
# Instalace
docker run --rm -v "$(pwd):/app" -w /app vspoint/php:8.5-fpm-alpine sh -c "composer install --no-interaction --prefer-dist"

# PHPStan level 6
docker run --rm -v "$(pwd):/app" -w /app vspoint/php:8.5-fpm-alpine sh -c "./vendor/bin/phpstan analyse --memory-limit=512M"

# ECS — nejdřív auto-fix, pak kontrola
docker run --rm -v "$(pwd):/app" -w /app vspoint/php:8.5-fpm-alpine sh -c "./vendor/bin/ecs check --fix && ./vendor/bin/ecs check"

# Unit testy (deterministické, bez sítě)
docker run --rm -v "$(pwd):/app" -w /app vspoint/php:8.5-fpm-alpine sh -c "./vendor/bin/phpunit --testsuite Unit --testdox"

# Integration testy (vyžadují sandbox tokens — viz README)
docker run --rm -v "$(pwd):/app" -w /app vspoint/php:8.5-fpm-alpine sh -c "./vendor/bin/phpunit --testsuite Integration --testdox"
```

**ECS, PHPStan a Unit testy musí projít čistě před každým commitem.** Workflow: `ecs --fix` → `phpstan analyse` → `phpunit Unit` → commit.

## Architecture

### Why three configs

KB issues **three separate apiKeys** in the developer portal (one for Client Registration, one for OAuth2, one for ADAA runtime). They are not interchangeable. Each layer therefore has its own config:

- `KbAdaaConfig` — ADAA runtime (`apiKey` + `environment`)
- `OAuth2Config` — token endpoint (`apiKey`, `clientId`, `clientSecret`, `redirectUri`, `environment`). `redirectUri` is sent on **every** token call including `refresh_token` — KB-specific quirk discovered against sandbox; the OAuth2 spec only mandates it on `authorization_code`. `OAuth2Service` reads it from the config so auto-refresh in `KbAdaaHttpClient` works without extra plumbing.
- `ClientRegistrationConfig` / `ClientRegistrationInlineConfig` / `ClientRegistrationP12Config` — mTLS (`apiKey`, cert path/PEM/P12, `environment`). All three implement `ClientRegistrationConfigInterface`; P12 internally calls `openssl_pkcs12_read()` and reuses the inline blob options. The P12 variant fails on legacy RC2/3DES-encrypted files under OpenSSL 3.x — document the `openssl pkcs12 -legacy` workaround.

Optional configs are passed as nullable arguments to `KbAdaaClient::create()`. Sub-services that depend on missing configs are exposed as `null` on the client.

### Why three HTTP clients

Each layer uses a **different auth model** that needs a different Guzzle configuration:

| Layer | Base URI per env | Auth | Content-Type |
|---|---|---|---|
| `KbAdaaHttpClient` | `api-gateway.kb.cz/[sandbox/]adaa/v2` | `apiKey` + `Bearer <access_token>` (with auto-refresh) | `application/json` |
| `OAuth2HttpClient` | `api-gateway.kb.cz/[sandbox/]oauth2/v3` | `apiKey` only | `application/x-www-form-urlencoded` |
| `ClientRegistrationHttpClient` | sandbox: same gateway; prod: **`client-registration.api-gateway.kb.cz`** (different host!) | `apiKey` + **mTLS** | `application/json` |

`Environment::getXxxBaseUri()` resolves the right URL per layer. **Prod client-registration has its own hostname** — don't assume one gateway for everything.

### Auto-refresh design (KbAdaaHttpClient)

Access tokens live 3 minutes. The client implements:

1. **Pre-flight:** `loadValidAccessToken()` reads from storage. If missing → `TokenRefreshFailedException`. If expired AND no `OAuth2Service` → `TokenRefreshFailedException`. If expired AND `OAuth2Service` set → refresh via `refreshAndSave()`.
2. **Post-flight 401 retry:** if KB unexpectedly rejects an unexpired token with 401, refresh once and retry the original request. Generate a new `x-correlation-id` on retry so KB logs distinguish the two attempts.
3. **Refresh-token rotation:** `AccessToken::withRefreshedAccess()` keeps the old refresh token if the response doesn't return a new one (some OAuth servers rotate, others don't). KB may or may not — we don't assume either way.

If the refresh itself fails (e.g. refresh token expired after 12 months), `tokenStorage->clear()` and re-throw as `TokenRefreshFailedException`. The caller must restart the full OAuth2 flow.

### Why ApplicationRegistration is not an HTTP service

KB does not expose application registration as a REST endpoint. The user must visit a browser URL. Our `ApplicationRegistrationService` is pure CPU:

1. `generateEncryptionKey()` — 32 raw bytes → base64
2. `buildRedirectUrl()` — JSON-serialise request → base64 → URL-encode → put as `registrationRequest` query param
3. `decryptResponse()` — base64url-decode salt + encryptedData, split off the last 16 bytes (GCM auth tag), `openssl_decrypt` with `aes-256-gcm`

**Key crypto details that are easy to get wrong:**
- The encrypted blob from KB is `ciphertext || authTag` concatenated (tag is appended, NOT prepended).
- GCM tag is exactly 16 bytes.
- `salt` query param is the AES-GCM IV.
- `encryptionKey` is the **raw key**, but transported as base64 — `base64_decode` it before passing to `openssl_decrypt`.
- KB uses **base64url** for the callback parameters (`-_` instead of `+/`, no `=` padding) but **regular base64** for the encryption key — different encodings!

### Why EventApiHandler is in src/EventApi not src/Service

Server-side. The user implements their own HTTP controllers; we just provide three things the controller calls:
- `handleEvent($json, $expectedKey, $providedKey): EventPayload` — constant-time key comparison (`hash_equals`) + JSON parse
- `versionResponseJson(): string` — always `{"version":"1.0"}`
- `errorResponseJson($message, ?$code): string` — KB error envelope shape

Intentionally framework-agnostic (no PSR-7 dep beyond the message interface needed for Guzzle).

### Serializer setup (CRITICAL)

`createSerializer()` registers normalizers in this order — order matters:

1. `TolerantBackedEnumNormalizer` — wraps Symfony's `BackedEnumNormalizer`; unknown wire enum values decode to `null` instead of throwing. Handles all our enums (`BalanceType`, `TransactionStatus`, ...). Opt into strict via `TolerantBackedEnumNormalizer::strictContext()`.
2. `BigDecimalNormalizer` — `Brick\Math\BigDecimal` for monetary values
3. `CurrencyNormalizer` — `Brick\Money\Currency` from ISO 4217 string
4. `LocalDateNormalizer` — `Brick\DateTime\LocalDate`
5. `LocalDateTimeNormalizer` — `Brick\DateTime\LocalDateTime`
6. `ZonedDateTimeNormalizer` — `Brick\DateTime\ZonedDateTime` (handles `Z` and `+02:00` offsets)
7. `ArrayDenormalizer` — typed arrays via `Type[]`
8. `ObjectNormalizer` with `MetadataAwareNameConverter` — DTOs

**CRITICAL**: `#[SerializedName]` is silently ignored if `MetadataAwareNameConverter` isn't passed to `ObjectNormalizer`. Lots of fields in ADAA differ from PHP camelCase conventions (`account_id` vs `accountId` vs `accountTypeId`), so if attribute renaming breaks, deserialization silently degrades to null fields.

## ADAA-specific quirks worth remembering

These are things a naive implementation would miss without reading docs or running against sandbox:

**Throughput & paging:**
- Transactions endpoint: **1 download per hour** per account. Hit it twice → `429 REQUEST_IS_THROTTLED`. For higher frequency you MUST use Event API subscriptions.
- When paging, the next page request must arrive **within 10 seconds** of the previous response, otherwise KB drops the cursor.
- `size` is capped at **100** by KB regardless of what you pass.
- Without `fromDateTime`/`toDateTime`, you get only the **last 90 days**.

**Account identifiers:**
- `accountId` is an opaque base64-encoded string (e.g. `Q1oxMzAxMDAwOTAxMTQ3NzcxODAwMjI3OkNaSw`). It's stable per account — cache it.
- IBAN is provided too, but ADAA URLs use `accountId`.
- Path-param `accountId` MUST be `rawurlencode`d (it can contain base64 padding chars).

**Transaction pairing:**
- `references.accountServicer` is the bank-side unique reference. Use it to track a transaction as it transitions from `PDNG` (pending/blocked) to `BOOK` (posted).

**Tokens:**
- Authorization code → expires in **2 minutes**.
- Access token → expires in **3 minutes**.
- Refresh token → expires in **12 months**.
- Refreshing too often returns **429 Too Many Requests**, so the client caches access tokens until just before expiry (30 s skew window).

**Webhook callback IPs:**
- KB calls your Event API endpoint only from `194.50.202.179` and `194.50.226.179`. Allowlist these in your firewall/WAF.
- HTTP 401/403/404 from your endpoint → KB marks subscription `STOPPED` permanently.
- HTTP 500 / timeout → circuit breaker, `SUSPENDED`; repeated failure → `STOPPED`.
- Must respond **HTTP 204 within 5 seconds**. Fetch transactions asynchronously, don't block the response.

**Three apiKeys, not one:**
- `developers.kb.cz` requires you to generate separate apiKeys for Client Registration, OAuth2, and ADAA. The same key won't work across endpoints. Don't try to reuse.

**Production vs sandbox URLs:**
- Sandbox: everything under `https://api-gateway.kb.cz/sandbox/{layer}/...`
- Production:
  - ADAA: `https://api-gateway.kb.cz/adaa/v2`
  - OAuth2: `https://api-gateway.kb.cz/oauth2/v3`
  - **Client Registration: `https://client-registration.api-gateway.kb.cz/v3`** (different host!)
  - Login UI: `https://login.kb.cz/autfe/ssologin` (different host!)

**Documentation portal:**
- `developers.kb.cz/service/AccountDirectAccessAPI-v2` is a SPA — Swagger UI loads via JS. `WebFetch` will not see content. Use the GitHub wiki at https://github.com/komercka/adaa-client/wiki for static docs.
- Official Java SDK and example apps live under https://github.com/komercka — useful as a reference implementation when the docs are vague.

## Adding a New Endpoint

1. Add DTOs in `src/DTO/{Group}/` — readonly classes with constructor promotion + `#[SerializedName]`.
2. Add the service in `src/Service/Adaa/{Group}Service.php` extending `AbstractApiService`.
3. Wire it as a `readonly` property in `KbAdaaClient::__construct()`.
4. Add a unit test in `tests/Unit/Serializer/SerializerRoundtripTest.php` for a sample JSON response.
5. Add an integration test in `tests/Integration/{Group}Test.php` if the endpoint is callable from sandbox.

## Key Conventions

- **Every PHP file MUST start with `declare(strict_types=1);`** immediately after `<?php`. No exceptions.
- All DTO properties use `readonly` constructor promotion with `#[SerializedName]` for API field names.
- Nullable (`?Type`) for all optional API response fields.
- `@param Type[] $field` PHPDoc is required on array properties so `PhpDocExtractor` can determine element type for deserialization.
- `TolerantBackedEnumNormalizer` must be registered before `ObjectNormalizer`.
- All HTTP error mapping goes through `Http\ErrorMapper::fromBadResponse()` — never throw raw Guzzle exceptions to the caller.
- Path segments are `rawurlencode`d in the service layer (because ADAA `accountId` and `subscriptionId` can contain reserved characters).
