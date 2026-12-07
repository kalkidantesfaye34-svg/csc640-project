# Stage 1 and Stage 2 Comparison

## Summary

Stage 1 is the original PHP REST API and Stage 2 is the Laravel reimplementation. The two implementations passed the same acceptance suite: 68 checks passed and 0 failed in both Stage 1 and Stage 2.

- [Stage 1 test results](./tests/stage1-test-results.md)
- [Stage 2 Laravel test results](./tests/stage2-laravel-test-results.md)
- [Latest setup and acceptance run](./tests/setup-results.md)

The latest setup run, recorded December 5, 2026, passed all 68 checks against the active Laravel application. These results confirm functional parity across registration, login, logout and token revocation, course and assignment CRUD operations, validation, authentication failures, expired and revoked tokens, and ownership checks.

## Observed Benefits

### Laravel implementation

- Laravel routes, controllers, middleware, Eloquent models, and migrations organize the application into framework conventions that are easier to navigate and extend.
- Eloquent provides explicit models and relationships instead of application code assembling every database query directly.
- Migrations make schema changes repeatable and version-controlled; they replace manual setup of the original schema for the active application.
- Laravel provides standard application conventions and its health route makes deployment readiness directly verifiable.

### Automation and containerization

- `setup.sh` provides a repeatable entry point that creates the initial environment file when needed, invokes the application setup script, and saves a concise acceptance-test report.
- `code/laravel/run.sh` checks prerequisites and credentials, installs Composer dependencies when needed, starts the PHP-FPM, MySQL, and NGINX services, waits for MySQL and Laravel health, applies migrations, and runs the acceptance suite.
- Docker Compose supplies isolated PHP, MySQL, and NGINX services with a persistent MySQL volume and a MySQL health check. A second implementation can use an isolated Compose project and database prefix.
- The acceptance suite uses the same 68 checks for both implementations, so the result compares behavior instead of relying on separate informal tests.
- The setup scripts stop on strict Bash errors and report failed database, health, migration, or test steps instead of continuing to a misleading success state.

## Observed Costs

- Docker and Docker Compose require an installed container runtime, more setup knowledge, local disk space, and more startup time than running PHP directly.
- Composer dependency installation and Docker image builds add the first-run cost of downloading packages and base images.
- Laravel and Composer add framework dependencies and vendor files that are larger and more complex than the Stage 1 PHP baseline.
- The project must maintain environment files, container configuration, service credentials, migrations, scripts, and acceptance tests. A framework or dependency upgrade can require changes across several of these areas.
- Existing Docker volumes are not automatically reconfigured when credentials change. The README documents the manual database-user repair steps for an existing volume.
- The setup scripts and Docker configuration are currently Unix-oriented Bash workflows. Contributors on other platforms need Docker support and a compatible shell.
- Strict automation does not remove all risk: container startup, migration history, port conflicts, stale volumes, and secret configuration can still fail and require inspection.

## Remaining Manual Work

- Install Docker Desktop and Git, clone the repository, copy or edit `code/.env`, and replace the example database passwords before the first setup.
- Choose host ports if the default API port 8080 or MySQL port 3306 conflict with another process.
- Review and rotate credentials for real deployments; the checked-in example credentials must not be reused.
- Create or repair application database users for a MySQL volume that was initialized before the Laravel configuration.
- Run `./setup.sh` after code or migration changes and review `tests/setup-results.md` for failures.
- Stop containers and decide whether to preserve or remove the MySQL data volume.
- Exercise browser presentation and any UI behavior not covered by the command-line acceptance suite.
- Configure and verify GitHub Pages publication, repository Pages settings, and the GitHub Actions workflow in the hosting repository.
- Establish release and backup procedures for database data, migrations, secrets, and container versions before production use.

## Test Evidence

| Implementation or run | Result | Evidence |
|---|---:|---|
| Stage 1 PHP API | 68 passed, 0 failed | [Stage 1 test results](./tests/stage1-test-results.md) |
| Stage 2 Laravel API | 68 passed, 0 failed | [Stage 2 Laravel test results](./tests/stage2-laravel-test-results.md) |
| Latest automated setup | 68 passed, 0 failed | [Setup and acceptance run](./tests/setup-results.md) |

The Stage 1 historical run passed 35 checks, but it predates the expanded suite and several security checks. It is not compared as an equal benchmark with the 68-check results.
