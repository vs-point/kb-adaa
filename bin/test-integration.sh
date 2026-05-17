#!/usr/bin/env bash
#
# Runs the integration test suite against the real KB sandbox.
#
# Reads sandbox apiKeys from `.secrets/` (see .secrets/README.md), exports them as env vars,
# and invokes phpunit inside the project's Docker image.
#
# Any extra arguments are forwarded to phpunit, e.g.:
#   ./bin/test-integration.sh --filter SandboxBootstrap
#
set -euo pipefail

cd "$(dirname "$0")/.."

ADAA_KEY_FILE=".secrets/sandbox-adaa-apikey.jwt"
OAUTH2_KEY_FILE=".secrets/sandbox-oauth2-apikey.jwt"

if [[ ! -s "$ADAA_KEY_FILE" || ! -s "$OAUTH2_KEY_FILE" ]]; then
    cat <<EOF >&2
Missing or empty sandbox apiKey file(s):
  - $ADAA_KEY_FILE
  - $OAUTH2_KEY_FILE

See .secrets/README.md for how to populate them.
EOF
    exit 1
fi

# Strip any trailing newlines / whitespace so curl headers stay valid.
KB_ADAA_API_KEY="$(tr -d '[:space:]' < "$ADAA_KEY_FILE")"
KB_ADAA_OAUTH2_API_KEY="$(tr -d '[:space:]' < "$OAUTH2_KEY_FILE")"
export KB_ADAA_API_KEY KB_ADAA_OAUTH2_API_KEY

IMAGE="${KB_ADAA_DOCKER_IMAGE:-vspoint/php:8.5-fpm-alpine}"

docker run --rm \
    -v "$(pwd):/app" \
    -w /app \
    -e KB_ADAA_API_KEY \
    -e KB_ADAA_OAUTH2_API_KEY \
    "$IMAGE" \
    sh -c "[ -d vendor ] || composer install --no-interaction --prefer-dist >/dev/null && ./vendor/bin/phpunit --testsuite Integration --testdox $*"
