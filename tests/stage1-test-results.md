# Stage 1 API Test Results

## Current Suite

The acceptance suite covers registration, login, logout and token revocation, course and assignment CRUD operations, validation failures, authentication failures, and cross-student ownership checks.

**Run date:** November 30, 2026
**Result:** **68 passed, 0 failed**

The suite was run through NGINX and MySQL in Docker using:

```bash
docker compose --env-file code/.env -f code/docker-compose.yml exec php php ../tests/acceptance.php
```

For normal use, run Compose from `code/` after creating `code/.env` from `.env.example`:

```bash
docker compose exec php php ../tests/acceptance.php
```

## Historical Result

An earlier version of the suite recorded **35 passed, 0 failed** on November 20, 2026. That run predates expanded validation and ownership checks, the logout endpoint, and environment-based database credentials.
