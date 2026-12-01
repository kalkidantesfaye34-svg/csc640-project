# Stage 2 Laravel API Test Results

**Run date:** November 30, 2026

Both implementations passed **68 checks with 0 failures** using fresh, isolated MySQL Compose projects.

The Laravel run used:

```bash
COMPOSE_PROJECT_NAME=stage2verify ./code/laravel/run.sh
```

The Stage 1 run used the same suite with its default API URL. The Laravel test database included the Stage 1 schema and the Laravel migrations. Laravel tables use a `laravel_` prefix, so the two implementations can share a database without overwriting each other's tables.

## Comparison

| Implementation | Result |
|---|---:|
| Stage 1 PHP API | 68 passed, 0 failed ([Stage 1 results](./stage1-test-results.md)) |
| Stage 2 Laravel API | 68 passed, 0 failed |

Both results use the same acceptance checks for registration, authentication, token expiry and revocation, course and assignment operations, validation, and ownership.
