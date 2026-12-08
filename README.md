# CSC640 Student Course Management REST API

## Project Overview

The active Student Course Management REST API is implemented with Laravel and MySQL. It provides student registration, authentication, course management, and assignment management.

The completed Stage 1 PHP API is retained as a comparison baseline for the acceptance tests. The Docker Compose application serves only the Laravel API; NGINX is its web server, not a separate API implementation.

## Project Technologies

- PHP 8.3
- MySQL 8.0
- NGINX
- Docker
- Docker Compose
- HTML and JavaScript
- Laravel (Stage 2)
- Eloquent ORM (Stage 2)
- Hugo (Stage 2)
- GitHub and GitHub.io (Stage 2)

## Project Features — Laravel API

### Student Authentication

- Student registration
- Student login
- Student logout and token revocation
- Password hashing and verification
- Bearer-token authentication
- Token expiration and validation

### Course Management

- Retrieve all courses
- Retrieve a course by ID
- Create a course
- Update a course
- Delete a course

### Assignment Management

- Retrieve all assignments
- Retrieve an assignment by ID
- Create an assignment
- Update an assignment
- Delete an assignment

### Security

- Passwords are stored using secure password hashing.
- Protected API endpoints require bearer-token authentication.
- Missing and invalid tokens are rejected.
- Expired tokens are rejected.
- Logging out revokes the active token.
- Resource ownership is checked where applicable.

## API Endpoints

All course and assignment endpoints require `Authorization: Bearer <token>`.

| Method | Endpoint | Auth | Key request fields | Success response |
|---|---|---|---|---|
| POST | `/api/register` | None | `name`, `email`, `password` | `201`: `message`, `user_id` |
| POST | `/api/login` | None | `email`, `password` | `200`: `token_type`, `token`, `expires_at` |
| POST | `/api/logout` | Bearer | None | `204`: empty body; revokes token |
| GET | `/api/courses` | Bearer | None | `200`: `{ "courses": [...] }` |
| GET | `/api/courses/{id}` | Bearer | Path `id` | `200`: `{ "course": ... }` |
| POST | `/api/courses` | Bearer | `course_name`, optional `course_code` | `201`: `message`, `course_id` |
| PUT | `/api/courses/{id}` | Bearer | Optional `course_name`, `course_code` | `200`: `message` |
| DELETE | `/api/courses/{id}` | Bearer | Path `id` | `204`: empty body |
| GET | `/api/assignments` | Bearer | None | `200`: `{ "assignments": [...] }` |
| GET | `/api/assignments/{id}` | Bearer | Path `id` | `200`: `{ "assignment": ... }` |
| POST | `/api/assignments` | Bearer | `course_id`, `title`; optional `description`, `due_date`, `grade` | `201`: `message`, `assignment_id` |
| PUT | `/api/assignments/{id}` | Bearer | Optional `title`, `description`, `due_date`, `grade` | `200`: `message` |
| DELETE | `/api/assignments/{id}` | Bearer | Path `id` | `204`: empty body |

Missing bearer tokens return `401`; malformed, invalid, expired, or revoked tokens return `403`. See [acceptance.md](./acceptance.md) for validation rules and error responses.

## Project Architecture

The active Laravel application uses:

- **Laravel/PHP:** Routes requests to controllers; Eloquent models and relationships handle application data.
- **MySQL:** Stores Laravel users, courses, assignments, and hashed bearer tokens.
- **NGINX:** Serves Laravel's `public/` directory and forwards PHP requests to PHP-FPM.
- **Docker Compose:** Runs Laravel's PHP-FPM service, MySQL, and NGINX. PHP waits for MySQL's health check before starting, so a fresh database has time to initialize.

### Database

The database is named `student_management`. Laravel migrations create the original table names:

- `users`
- `courses`
- `assignments`
- `api_tokens`

The Stage 1 schema remains in `code/database/schema.sql` as a reference and is not loaded by Docker Compose; Laravel migrations own the active schema. Connection credentials are supplied through the ignored `code/.env` file; see `code/.env.example` for the required variable names.

## Repository Structure

The repository includes the following organization:

```text
csc640-project/
│
├── code/
│   ├── laravel/
│   │   ├── app/
│   │   ├── database/migrations/
│   │   ├── routes/api.php
│   │   ├── composer.json
│   │   └── run.sh
│   ├── src/
│   │   ├── index.php
│   │   └── test.html               # Stage 1 comparison source
│   ├── config/
│   │   └── database.php
│   ├── database/
│   │   └── schema.sql
│   ├── nginx/
│   │   └── default.conf
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── .dockerignore
│   └── .env.example
│
├── presentation/
│   ├── stage1-api-tutorial.md
│   └── Stage1-api-tutorial.pdf
│
├── plan/
│   ├── master-plan.md
│   ├── hw4_plan_stage1.md
│   ├── hw4_plan_stage2.md
│
├── tests/
│   ├── acceptance.php
│   ├── stage1-test-results.md
│   └── stage2-laravel-test-results.md
│
├── .dockerignore
├── acceptance.md
├── README.md
├── comparison.md
└── .gitignore
```

The Docker Compose file is `code/docker-compose.yml`; there is no root-level Compose file. The Docker build context excludes local environment files, Composer dependencies, and Git metadata through `code/.dockerignore`.

## Installation and Setup

### Requirements

Install the following tools:

- Docker Desktop
- Git
- Visual Studio Code (recommended)

### Clone the Repository

```bash
git clone https://github.com/kalkidantesfaye34-svg/csc640-project.git

cd csc640-project
```

### Build and Start the Laravel Application

From the repository root, start the Laravel application and its acceptance tests:

```bash
./setup.sh
```

On the first run, the script creates `code/.env` from the example and stops. Set unique database passwords in that file and run the script again. It creates the Laravel environment file if needed, runs migrations, starts the MySQL, PHP-FPM, and NGINX services, then runs the acceptance tests. The test checks and summary are saved to [tests/setup-results.md](./tests/setup-results.md).

For a fresh setup, Compose initializes the database and application user when it creates the MySQL data volume.
The default published ports are `8080` for the API and `3306` for MySQL. Set `APP_HTTP_PORT` or `MYSQL_PUBLISHED_PORT` in `code/.env` if those host ports are already in use.

### Purpose of `run.sh`

[`code/laravel/run.sh`](./code/laravel/run.sh) is the project's repeatable setup and verification entry point. It checks the environment configuration and Composer dependencies, starts the MySQL, PHP-FPM, and NGINX services, waits until Laravel's configured MySQL credentials can connect, generates `APP_KEY` if needed, applies Laravel migrations, then waits for the `/up` health endpoint through NGINX before running the Laravel acceptance tests. It uses Laravel migrations for schema changes; the PDO probe only checks database connectivity.

The script uses Bash's strict error options so failed setup steps are not silently ignored. It uses Docker Compose to start services and execute commands inside the PHP container, and Laravel's migration and health-check mechanisms to verify that the application is ready before acceptance tests run.

References:

- [GNU Bash manual: The `set` builtin](https://www.gnu.org/software/bash/manual/html_node/The-Set-Builtin.html)
- [Composer CLI: `install`](https://getcomposer.org/doc/03-cli.md#install-i)
- [Docker Compose: `up`](https://docs.docker.com/reference/cli/docker/compose/up/) and [`exec`](https://docs.docker.com/reference/cli/docker/compose/exec/)
- [PHP manual: `PDO::__construct`](https://www.php.net/manual/en/pdo.construct.php)
- [Laravel 12: Database migrations](https://laravel.com/docs/12.x/migrations)
- [Laravel 12: Deployment health route](https://laravel.com/docs/12.x/deployment#the-health-route)
- [Laravel 12: Encryption key configuration](https://laravel.com/docs/12.x/encryption#using-the-encrypter)

### Access the Application

The active API is served through NGINX at:

```text
http://localhost:8080/api
```

The Stage 1 `test.html` page is retained as a reference and is not served by the active application.

### Stop the Application

```bash
docker compose --env-file code/.env -f code/docker-compose.yml down
```

This stops and removes the containers and network but preserves the database volume.

### Existing Database Volume

This section is only for upgrading an existing deployment. MySQL applies initialization variables only when it creates a new data volume, so a volume created before the application user was configured may not have that user. A reviewer starting with a fresh volume can skip these steps.

If needed, connect to MySQL using the existing administrator account and create the application user, substituting the values from `.env`:

```sql
CREATE USER IF NOT EXISTS 'student_app'@'%' IDENTIFIED BY 'REPLACE_WITH_DB_PASSWORD';
GRANT ALL PRIVILEGES ON student_management.* TO 'student_app'@'%';
```

If the user already exists but its password differs from `DB_PASSWORD`, use `ALTER USER` to update it. Changing `MYSQL_ROOT_PASSWORD` in `.env` does not rotate the password of an already-initialized database. Do not remove the data volume unless its contents may be discarded.

## Testing

Run the Laravel acceptance tests from `code/` after starting the application:

```bash
docker compose exec php php ../tests/acceptance.php
```

The suite targets Laravel by default and covers authentication, logout and token revocation, CRUD operations, validation failures, token errors, and ownership checks. See [stage2-laravel-test-results.md](./tests/stage2-laravel-test-results.md) for the side-by-side results; Stage 1 remains the comparison baseline.

## Stage 2 — Laravel API

The Laravel implementation in `code/laravel/` is the only API served by the project. It uses Laravel routes, controllers, Eloquent models, and migrations, with the original Stage 1 table names.

Laravel authentication issues opaque 64-character Bearer tokens, stores only their SHA-256 hashes, expires them after 24 hours, and revokes them on logout.

Build and start the Laravel application, then run its acceptance tests with:

```bash
./setup.sh
```

The script starts MySQL, PHP-FPM, and NGINX; runs Laravel migrations; waits for Laravel to respond through NGINX; and runs the acceptance checks against Laravel. NGINX serves only Laravel. The Stage 1 PHP source remains in the repository for rubric comparison but is not exposed as an API.

The Laravel acceptance results and comparison with Stage 1 are in [tests/stage2-laravel-test-results.md](./tests/stage2-laravel-test-results.md).

## Documentation

The project documentation includes:

- API tutorial in Markdown
- API tutorial in PDF
- Hugo documentation website source
- Acceptance criteria
- Automated acceptance test results
- Stage 1 and Stage 2 comparison
- Master project plan
- Stage 1 evaluation
- Stage 2 development plan

See [comparison.md](./comparison.md) and the `presentation/`, `plan/`, and `tests/` folders.

### Build the Hugo documentation

Hugo is available in the project root:

```bash
hugo
```

The generated site is written to `public/`. To preview the site locally:

```bash
hugo server
```

### Publish the Hugo documentation

GitHub Actions builds the site on pushes to `main` and `Stage2-milestone2`, and deploys it to GitHub Pages from `main`. The workflow can also be started manually from the Actions tab; deployment is limited by the repository's `github-pages` environment branch policy. The published site is at [https://kalkidantesfaye34-svg.github.io/csc640-project/](https://kalkidantesfaye34-svg.github.io/csc640-project/). See the [Build and deploy Hugo site workflow](https://github.com/kalkidantesfaye34-svg/csc640-project/actions/workflows/hugo-pages.yml) for its run history.

## Project Milestones

### Stage 1 — Completed (comparison baseline)

- Set up PHP, MySQL, NGINX, and Docker Compose.
- Implemented student registration and login.
- Implemented logout and bearer-token revocation.
- Implemented bearer-token authentication.
- Implemented course management.
- Implemented assignment management.
- Created the database schema.
- Created the browser-based API testing page.
- Prepared automated acceptance tests.
- Created API tutorial documentation.

### Stage 2 — In Progress (active Laravel API)

Stage 2 reimplements the API using:

1. Laravel framework and MVC architecture.
2. Laravel routes and controllers.
3. Models and Eloquent ORM.
4. Database migrations.
5. Docker containerization with PHP and NGINX.
6. Automation and DevOps practices.
7. Hugo static documentation website.
8. GitHub.io deployment.

## Project Repositories

- **Source Code:** https://github.com/kalkidantesfaye34-svg/csc640-project
- **Documentation:** https://github.com/kalkidantesfaye34-svg/csc640-documentation

## References and Acknowledgments

### ASE230 Course Lecture References

The project uses concepts and learning materials from ASE230 course documentation, including:

- Module 1 — First PHP Server.
- Module 1 — Connect PHP with MySQL.
- Module 1 — Request and Response with PHP.
- Module 1 — Webserver Using NGINX.
- Module 1 — REST API.
- Module 1 — Security.

### AI Assistance

I used ChatGPT (OpenAI) for assistance with portions of the PHP code, code examples, debugging, and understanding implementation concepts. I reviewed, modified, and tested the code integrated into my project and can explain its functionality and test results.

## Current Project Status

- **Stage 1:** Completed.
- **Stage 2 Milestone 1 — Laravel API:** Completed November 30, 2026.
- **Stage 2 Milestone 2 — Automation, Docker, and documentation:** Planned.

The remaining Stage 2 work focuses on Docker, automation and DevOps, Hugo, and GitHub Pages deployment.