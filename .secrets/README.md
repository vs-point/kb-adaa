# Local sandbox credentials

This directory holds **sandbox API keys** used by the integration test suite. Files here are
gitignored except this README — never commit a real key.

## Required files

| Filename | Content | Maps to env var |
|---|---|---|
| `sandbox-adaa-apikey.jwt` | ADAA-subscribed apiKey (raw JWT, single line, no quotes) | `KB_ADAA_API_KEY` |
| `sandbox-oauth2-apikey.jwt` | OAuth2-subscribed apiKey (raw JWT, single line, no quotes) | `KB_ADAA_OAUTH2_API_KEY` |

## How to obtain

1. Register at <https://developers.kb.cz>.
2. Create an application, then generate **two separate apiKeys** — one subscribed to
   `AccountDirectAccessAPI v2` and one to `OAuth2 v3`. They are not interchangeable.
3. Choose **SANDBOX** key type on both.
4. Paste each JWT (the whole `xxx.yyy.zzz` string) into the corresponding file above, no trailing newline.

## Running integration tests locally

After both files are present:

```bash
./bin/test-integration.sh
```

Filters and extra `phpunit` args pass through:

```bash
./bin/test-integration.sh --filter SandboxBootstrap
```

The script reads both files, exports them as env vars, and runs the integration suite inside
the project's Docker image. KB sandbox is contacted for real — expect occasional 5xx during
maintenance windows.

## CI

In GitLab the same env vars are populated from project **Settings → CI/CD → Variables**:

| Variable name | Type | Masked | Protected |
|---|---|---|---|
| `KB_ADAA_API_KEY` | Variable | yes | yes (main branch) |
| `KB_ADAA_OAUTH2_API_KEY` | Variable | yes | yes (main branch) |

The `integration` pipeline stage runs automatically when both are set; it is skipped on
forks / branches without access to the protected variables.
