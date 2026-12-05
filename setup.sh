#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RESULTS_FILE="$ROOT_DIR/tests/setup-results.md"
RUN_OUTPUT="$(mktemp "${TMPDIR:-/tmp}/csc640-setup.XXXXXX")"
trap 'rm -f -- "$RUN_OUTPUT"' EXIT

bash "$ROOT_DIR/code/laravel/run.sh" 2>&1 | tee "$RUN_OUTPUT"

if ! grep -q '^Total:' "$RUN_OUTPUT"; then
    echo "Acceptance test summary was not found; results were not saved." >&2
    exit 1
fi

{
    printf '# Setup and Acceptance Test Results\n\n'
    printf '**Run date:** %s\n\n' "$(date -u '+%Y-%m-%d %H:%M UTC')"
    printf '```text\n'
    grep -E '^(PASS:|FAIL:|Passed:|Failed:|Total:|ALL ACCEPTANCE TESTS PASSED!|SOME TESTS FAILED\.)' "$RUN_OUTPUT"
    printf '```\n'
} > "$RESULTS_FILE"

printf '\nSaved acceptance results to %s\n' "$RESULTS_FILE"
