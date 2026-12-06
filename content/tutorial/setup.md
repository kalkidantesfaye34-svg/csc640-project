+++
title = "Setup and Startup"
description = "Start the API with Docker Compose"
weight = 10
+++

The Docker Compose configuration is in `code/`.

```bash
cd code
cp .env.example .env
# Replace both sample passwords in .env with unique values.
docker compose up -d --build
```

The API is available at `http://localhost:8080/api`.

The browser-based testing page is available at `http://localhost:8080/test.html`.

## Useful commands

```bash
docker compose ps
docker compose logs php
docker compose logs nginx
docker compose logs mysql
```

Stop the application with:

```bash
docker compose down
```

Do not use `docker compose down -v` unless you intentionally want to remove the database volume and all stored data.
