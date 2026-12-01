# CSC640 Student Course Management REST API

## Project Overview

The Student Course Management REST API is a PHP and MySQL-based application developed for CSC640. It provides REST API functionality for student registration, authentication, course management, and assignment management.

The project uses PHP, MySQL, NGINX, and Docker Compose to provide a containerized API environment.

Stage 1 has been completed. Stage 2 will extend the project using Laravel, Eloquent ORM, database migrations, Docker, automation and DevOps practices, Hugo, and GitHub.io deployment.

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

## Project Features — Stage 1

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

The Stage 1 application uses:

- **PHP:** Handles API requests and application logic.
- **MySQL:** Stores student, course, assignment, and authentication data.
- **NGINX:** Serves API requests.
- **Docker Compose:** Runs the PHP, MySQL, and NGINX services.

### Database

The database is named `student_management`.

Main database tables include:

- `users`
- `courses`
- `assignments`
- `api_tokens`

The database schema is in `code/database/schema.sql`. Connection credentials are supplied through the ignored `code/.env` file; see `code/.env.example` for the required variable names.

## Repository Structure

The repository includes the following organization:

```text
csc640-project/
│
├── code/
│   ├── src/
│   │   ├── index.php
│   │   └── test.html
│   ├── config/
│   │   └── database.php
│   ├── database/
│   │   └── schema.sql
│   ├── nginx/
│   │   └── default.conf
│   ├── Dockerfile
│   ├── docker-compose.yml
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
│   └── stage1-test-results.md
│
├── .dockerignore
├── acceptance.md
├── README.md
└── .gitignore
```

The Docker Compose file is `code/docker-compose.yml`; there is no root-level Compose file.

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
cd code
```

### Build and Start the Application

Create a local environment file from the example and replace both sample passwords with unique values:

```bash
cp .env.example .env
```

Keep `.env` private; it is ignored by Git. Then, from the `code/` directory, start the services:

```bash
docker compose up -d --build
```

This starts the PHP, MySQL, and NGINX containers.

For a fresh setup, no manual database-user creation is needed. Docker Compose initializes the database and application user when it creates the MySQL data volume.

### Access the Application

Open the following address in your browser:

```text
http://localhost:8080/test.html
```

This opens the HTML/JavaScript API testing page.

### Stop the Application

```bash
docker compose down
```

### Existing Database Volume

This section is only for upgrading an existing deployment. MySQL applies initialization variables only when it creates a new data volume, so a volume created before the application user was configured may not have that user. A reviewer starting with a fresh volume can skip these steps.

If needed, connect to MySQL using the existing administrator account and create the application user, substituting the values from `.env`:

```sql
CREATE USER IF NOT EXISTS 'student_app'@'%' IDENTIFIED BY 'REPLACE_WITH_DB_PASSWORD';
GRANT ALL PRIVILEGES ON student_management.* TO 'student_app'@'%';
```

If the user already exists but its password differs from `DB_PASSWORD`, use `ALTER USER` to update it. Changing `MYSQL_ROOT_PASSWORD` in `.env` does not rotate the password of an already-initialized database. Do not remove the data volume unless its contents may be discarded.

## Testing

Run the automated acceptance tests from `code/`:

```bash
docker compose exec php php ../tests/acceptance.php
```

The latest recorded run passed **68 checks with 0 failures**. The suite covers authentication, logout and token revocation, CRUD operations, validation failures, token errors, and ownership checks. See [stage1-test-results.md](./tests/stage1-test-results.md) for the run details.

The browser-based test page can also be used to test API functionality.

## Documentation

The project documentation includes:

- API tutorial in Markdown
- API tutorial in PDF
- Acceptance criteria
- Automated acceptance test results
- Master project plan
- Stage 1 evaluation
- Stage 2 development plan

See the `presentation/`, `plan/`, and `tests/` folders.

## Project Milestones

### Stage 1 — Completed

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

### Stage 2 — Planned

Stage 2 will focus on:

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
- **Stage 2:** Planned / Not yet completed.

The project will continue with Laravel, ORM, Docker, automation and DevOps, Hugo, and GitHub.io deployment.