#!/usr/bin/env bash
set -Eeuo pipefail

LARAVEL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CODE_DIR="$(dirname "$LARAVEL_DIR")"
REPO_DIR="$(cd "$CODE_DIR/.." && pwd)"
CODE_ENV="$CODE_DIR/.env"
COMPOSE_FILE="$CODE_DIR/docker-compose.yml"
COMPOSER_STATE="$LARAVEL_DIR/vendor/composer/installed.json"
RESULTS_FILE="$REPO_DIR/tests/setup-results.md"
TEST_OUTPUT="$(mktemp "${TMPDIR:-/tmp}/csc640-acceptance.XXXXXX")"
trap 'rm -f -- "$TEST_OUTPUT"' EXIT

if [[ ! -f "$CODE_ENV" ]]; then
    cp "$CODE_DIR/.env.example" "$CODE_ENV"
    echo "Created code/.env from the example. Set database credentials and rerun this script." >&2
    exit 1
fi

if grep -Eq '^(DB_PASSWORD=change-this-app-password|MYSQL_ROOT_PASSWORD=change-this-root-password)$' "$CODE_ENV"; then
    echo "Replace the placeholder database passwords in code/.env before continuing." >&2
    exit 1
fi

if [[ ! -f "$LARAVEL_DIR/.env" ]]; then
    cp "$LARAVEL_DIR/.env.example" "$LARAVEL_DIR/.env"
fi

if [[ ! -f "$LARAVEL_DIR/vendor/autoload.php" \
    || "$LARAVEL_DIR/composer.json" -nt "$COMPOSER_STATE" \
    || "$LARAVEL_DIR/composer.lock" -nt "$COMPOSER_STATE" ]]; then
    docker run --rm \
        --volume "$LARAVEL_DIR:/app" \
        --workdir /app \
        composer:2 install --no-interaction --prefer-dist
fi

compose() {
    docker compose --env-file "$CODE_ENV" -f "$COMPOSE_FILE" "$@"
}

compose up -d --build mysql php nginx

database_ready=0
for attempt in {1..30}; do
    if compose exec -T php php -r '
        try {
            new PDO(
                "mysql:host=".getenv("DB_HOST").";port=3306;dbname=".getenv("DB_NAME"),
                getenv("DB_USER"),
                getenv("DB_PASSWORD"),
                [PDO::ATTR_TIMEOUT => 2]
            );
        } catch (PDOException) {
            exit(1);
        }
    ' >/dev/null 2>&1; then
        database_ready=1
        break
    fi
    sleep 1
done

if [[ "$database_ready" -ne 1 ]]; then
    compose logs --tail=80 mysql >&2 || true
    echo "MySQL did not accept a connection using the Laravel database credentials." >&2
    exit 1
fi

if ! grep -Eq '^APP_KEY=base64:.+' "$LARAVEL_DIR/.env"; then
    compose exec -T php php laravel/artisan key:generate --force
fi

compose exec -T php php laravel/artisan migrate --force

api_ready=0
for attempt in {1..30}; do
    if compose exec -T php php -r '
        $response = @file_get_contents("http://nginx/up");
        $status = $http_response_header[0] ?? "";
        exit($response !== false && preg_match("/^HTTP\\/\\S+ 200(?: |$)/", $status) === 1 ? 0 : 1);
    '; then
        api_ready=1
        break
    fi
    sleep 1
done

if [[ "$api_ready" -ne 1 ]]; then
    compose logs --tail=80 nginx php >&2 || true
    echo "Laravel did not become reachable through NGINX." >&2
    exit 1
fi

test_status=0
if compose exec -T \
    -e TEST_IMPLEMENTATION=laravel \
    -e API_BASE_URL=http://nginx/api \
    -e LARAVEL_APP_PATH=/var/www/html/code/laravel \
    php php ../tests/acceptance.php 2>&1 | tee "$TEST_OUTPUT"; then
    test_status=0
else
    test_status=$?
fi

if ! grep -q '^Total:' "$TEST_OUTPUT"; then
    echo "Acceptance test summary was not found; results were not saved." >&2
    if [[ "$test_status" -eq 0 ]]; then
        exit 1
    fi
    exit "$test_status"
fi

{
    printf '# Setup and Acceptance Test Results\n\n'
    printf '**Run date:** %s\n\n' "$(date -u '+%Y-%m-%d %H:%M UTC')"
    printf '```text\n'
    grep -E '^(PASS:|FAIL:|Passed:|Failed:|Total:|ALL ACCEPTANCE TESTS PASSED!|SOME TESTS FAILED\.)' "$TEST_OUTPUT"
    printf '```\n'
} > "$RESULTS_FILE"

printf '\nSaved acceptance results to %s\n' "$RESULTS_FILE"

if [[ "$test_status" -ne 0 ]]; then
    echo "Acceptance tests failed; review the saved results." >&2
    exit "$test_status"
fi
