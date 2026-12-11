# Student Course Management API

A React app and Laravel REST API for student registration and managing courses, assignments, and grades. The application uses MySQL and runs with Docker Compose.

## Requirements

### To run the app and API

- Docker Desktop, or Docker Engine with the Compose plugin
- Git
- Bash

Docker builds the React app and serves it through NGINX alongside the Laravel 12 API, powered by PHP 8.3-FPM and MySQL 8.0. The setup script uses Composer 2 in Docker. Node.js is only needed on the host for frontend development.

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

On the first run, the script creates `code/.env` from the example and exits. Edit `code/.env` and replace the sample `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` values with unique passwords. If Laravel reports a database connection error, see [Troubleshooting](#troubleshooting). After editing the file, run [`code/laravel/run.sh`](./code/laravel/run.sh) to start the application and tests:

```bash
bash code/laravel/run.sh
```

The runner installs Composer dependencies when needed, builds the React app, starts MySQL, PHP-FPM, and NGINX, and applies migrations. It waits for the API to become healthy, runs the acceptance tests, and saves their summary to [`tests/setup-results.md`](./tests/setup-results.md). The root `./setup.sh` script invokes this same runner. Keep `code/.env` private. Git ignores it.

## Open Course Planner

Open [http://localhost:8080](http://localhost:8080) and create an account or sign in. Start with a course, then add assignments and enter due dates or grades as needed. If you changed `APP_HTTP_PORT`, use that port in the URL.

## Develop the frontend

With the Docker stack running and Node.js 24 or newer installed, run these commands from the repository root:

```bash
cd frontend
npm ci
npm run dev
```

Open [http://localhost:5173](http://localhost:5173). Vite reloads the app as you edit it and proxies `/api` to the local Docker server. If the API uses a different port, set `API_PROXY_TARGET` when you start Vite, for example `API_PROXY_TARGET=http://127.0.0.1:8081 npm run dev`.

Run `npm run lint` and `npm run build` from `frontend/` to check changes. The Vite build writes static files to `frontend/dist/`. Rerun `./setup.sh` from the repository root to rebuild the app served by Docker.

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

### Create a fresh database volume

If you do not know the old MySQL root password and do not need the data in the existing database, remove the old Compose volume. **This permanently deletes all data stored in that MySQL volume.**

1. Make sure `code/.env` exists. If it does not, run `./setup.sh` once to create it; the script exits after creating the file. Set the desired `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and `MYSQL_ROOT_PASSWORD` values in `code/.env`.
2. From the repository root, stop the Compose services and remove their volumes:

   ```bash
   docker compose --env-file code/.env -f code/docker-compose.yml down --volumes
   ```

3. Start the application again:

   ```bash
   ./setup.sh
   ```

   Compose creates a new MySQL volume and initializes its database and credentials from `code/.env`.

Do not use this reset procedure if you need to keep the existing database data.

## Additional project documents

Planning documents are in [`plan/`](./plan/). The API tutorial is available in Markdown and PDF in [`presentation/`](./presentation/).

## Preview the documentation locally

From the repository root, start Hugo's development server:

```bash
hugo server
```

No separate `hugo` build is needed; the server builds and serves the site directly from its source files. Open [http://localhost:1313](http://localhost:1313) in your browser. Stop the server with `Ctrl+C`.

## Acknowledgments and references

### Course materials

The project draws on concepts from these course materials:

- **ASE420:** [Module 1 — APIEC (OOP/software design, requirements, and testing)](https://github.com/nkuase/ase420/tree/main/module1/pdf/2.%20APIEC), [Module 1 — SOLID](https://github.com/nkuase/ase420/tree/main/module1/pdf/3.%20SOLID), [Module 2 — Design Patterns](https://github.com/nkuase/ase420/tree/main/module2/pdf/1.%20Design%20Patterns), and [Module 2 — Refactoring](https://github.com/nkuase/ase420/tree/main/module2/pdf/2.%20Refactoring).
- **ASE285:** [Module 1 — High-level Languages (JavaScript, TypeScript, and React)](https://github.com/nkuase/ase285/tree/main/module1/pdf/1%20high%20level%20languages), [Module 1 — Software Process](https://github.com/nkuase/ase285/tree/main/module1/pdf/2%20software%20process), [Module 2 — Git](https://github.com/nkuase/ase285/tree/main/module2/pdf/git), [Module 2 — Security](https://github.com/nkuase/ase285/tree/main/module2/pdf/security), and [Module 3 — DevOps and Docker](https://github.com/nkuase/ase285/tree/main/module3/pdf/devops).

### AI assistance

ChatGPT (OpenAI) was used for assistance with code examples, debugging, and understanding implementation concepts. Suggestions were reviewed, adapted, and tested before being incorporated into the project.

### Online technical references

- [Laravel 12 documentation](https://laravel.com/docs/12.x)
- [React documentation](https://react.dev/learn)
- [Vite guide](https://vite.dev/guide/)
- [Docker Compose documentation](https://docs.docker.com/compose/)
- [MySQL 8.0 Reference Manual](https://dev.mysql.com/doc/refman/8.0/en/)
- [NGINX Beginner's Guide](https://nginx.org/en/docs/beginners_guide.html)
- [Hugo documentation](https://gohugo.io/documentation/)
- [GitHub Actions documentation](https://docs.github.com/en/actions)
- [Composer documentation](https://getcomposer.org/doc/)
