+++
title = "Setup and Startup"
description = "Start the Laravel API with Docker Compose"
weight = 10
+++

From the repository root, run the setup script:

```bash
./setup.sh
```

On its first run, the script creates `code/.env` from the example and exits. Replace the sample `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` values with unique passwords, then run `./setup.sh` again. The script starts MySQL, PHP-FPM, and NGINX, applies Laravel migrations, and runs the API acceptance tests.

The API is available at `http://localhost:8080`; API endpoints use the `/api` prefix. The unauthenticated health check is `http://localhost:8080/up`.

## Useful commands

Run these from the repository root:

```bash
docker compose --env-file code/.env -f code/docker-compose.yml ps
docker compose --env-file code/.env -f code/docker-compose.yml logs php
docker compose --env-file code/.env -f code/docker-compose.yml logs nginx
docker compose --env-file code/.env -f code/docker-compose.yml logs mysql
```

Stop the application while preserving the database volume:

```bash
docker compose --env-file code/.env -f code/docker-compose.yml down
```
