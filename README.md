# Student Course Management API

A Laravel REST API for student registration, authentication, and managing courses and assignments. The application uses MySQL and runs with Docker Compose.

## Requirements

### To run the API

- Docker Desktop, or Docker Engine with the Compose plugin
- Git
- Bash

The application stack runs in Docker and includes PHP 8.3-FPM, Laravel 12, Composer 2, MySQL 8.0, and NGINX. You do not need to install PHP, Composer, MySQL, or NGINX on the host.

### To build or preview the documentation site

- Hugo Extended 0.169.0 or newer

Hugo is optional when you only want to run the API.

## Set up and start

Clone the repository and enter its directory:

```bash
git clone https://github.com/kalkidantesfaye34-svg/csc640-project.git
cd csc640-project
```

Run the setup script:

```bash
./setup.sh
```

On the first run, the script creates `code/.env` from the example and exits. Edit `code/.env` and replace the sample `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` values with unique passwords. After editing the file, run [`code/laravel/run.sh`](./code/laravel/run.sh) to start the application and tests:

```bash
bash code/laravel/run.sh
```

The runner installs Composer dependencies when needed, starts MySQL, PHP-FPM, and NGINX, applies migrations, waits for the API to become healthy, runs the acceptance tests, and saves their summary to [`tests/setup-results.md`](./tests/setup-results.md). The root `./setup.sh` script invokes this same runner. Keep `code/.env` private; it is ignored by Git.

## Access the API

The API is served through NGINX at `http://localhost:8080`. Use `/up` for the health check. API routes use the `/api` prefix; `/api` by itself is not a web page.

Register a student:

```bash
curl -i http://localhost:8080/api/register \
  -H 'Content-Type: application/json' \
  -d '{"name":"Alex Student","email":"alex@example.com","password":"ReplaceThisPassword!"}'
```

Log in to receive a bearer token:

```bash
curl -i http://localhost:8080/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"alex@example.com","password":"ReplaceThisPassword!"}'
```

Use the returned token to access protected endpoints:

```bash
curl -i http://localhost:8080/api/courses \
  -H 'Authorization: Bearer YOUR_TOKEN'
```

Course and assignment routes require a bearer token. Tokens expire after 24 hours and are revoked when you log out. See [`acceptance.md`](./acceptance.md) for all endpoints, fields, and response codes.

## Run the acceptance tests

The setup script runs the acceptance suite automatically. To run it again while the services are running:

```bash
docker compose --env-file code/.env -f code/docker-compose.yml exec -T \
  php php ../tests/acceptance.php
```

## Stop the application

From the repository root:

```bash
docker compose --env-file code/.env -f code/docker-compose.yml down
```

This stops and removes the containers but preserves the MySQL data volume. Do not add `-v` unless you intend to delete the database data.

## Troubleshooting

- **Port is already in use:** Change `APP_HTTP_PORT` (default `8080`) or `MYSQL_PUBLISHED_PORT` (default `3306`) in `code/.env`, then rerun the setup script.
- **Check service status or logs:**

  ```bash
  docker compose --env-file code/.env -f code/docker-compose.yml ps
  docker compose --env-file code/.env -f code/docker-compose.yml logs php
  docker compose --env-file code/.env -f code/docker-compose.yml logs nginx
  docker compose --env-file code/.env -f code/docker-compose.yml logs mysql
  ```

### Existing MySQL volume or changed credentials

MySQL applies `MYSQL_ROOT_PASSWORD`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` when it initializes a new data volume. Editing `code/.env` does not change credentials or database settings already stored in an existing volume.

If you know the credentials already configured in MySQL, put those existing values back in `code/.env` and run `bash code/laravel/run.sh`. In particular, `MYSQL_ROOT_PASSWORD` must match the current MySQL root password for the health check to pass.

If you want to set or reset the application user's password, set `DB_PASSWORD` in `code/.env` to the new value and connect to MySQL using the existing root password:

```bash
docker compose --env-file code/.env -f code/docker-compose.yml up -d mysql
docker compose --env-file code/.env -f code/docker-compose.yml exec mysql mysql -u root -p
```

At the MySQL prompt, replace `student_app`, `student_management`, and `REPLACE_WITH_DB_PASSWORD` with the `DB_USER`, `DB_NAME`, and `DB_PASSWORD` values from `code/.env`, then run:

```sql
CREATE USER IF NOT EXISTS 'student_app'@'%' IDENTIFIED BY 'REPLACE_WITH_DB_PASSWORD';
ALTER USER 'student_app'@'%' IDENTIFIED BY 'REPLACE_WITH_DB_PASSWORD';
GRANT ALL PRIVILEGES ON student_management.* TO 'student_app'@'%';
```

Exit the MySQL prompt and run `bash code/laravel/run.sh` again. Do not change `MYSQL_ROOT_PASSWORD` unless you also change the root password in MySQL. If you do not know the existing root password, do not delete the data volume; recover administrator access or restore the original credentials first.

## Additional project documents

Planning documents are in [`plan/`](./plan/). The API tutorial is available in Markdown and PDF in [`presentation/`](./presentation/).

## Preview the documentation locally

From the repository root, start Hugo's development server:

```bash
hugo server
```

No separate `hugo` build is needed; the server builds and serves the site directly from its source files. Open [http://localhost:1313](http://localhost:1313) in your browser. Stop the server with `Ctrl+C`.
