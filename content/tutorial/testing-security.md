+++
title = "Testing and Security"
description = "Status codes, acceptance tests, browser testing, database structure, and security controls"
weight = 50
+++

## HTTP status codes

| Status | Meaning |
|---|---|
| `200 OK` | Request completed successfully |
| `201 Created` | New resource created successfully |
| `204 No Content` | Request completed successfully with an empty body |
| `400 Bad Request` | Invalid or missing request information |
| `401 Unauthorized` | Bearer token is missing or login credentials are incorrect |
| `403 Forbidden` | Bearer token is malformed, invalid, expired, or revoked |
| `404 Not Found` | Resource not found or not accessible |
| `409 Conflict` | Resource conflicts with existing data |
| `500 Internal Server Error` | Unexpected server-side failure |

## Successful and failed examples

### Successful login

```http
POST /api/login
Content-Type: application/json
```

```json
{
  "email": "alex@example.com",
  "password": "Student123!"
}
```

Response: `200 OK`

```json
{
  "message": "Login successful",
  "token_type": "Bearer",
  "token": "YOUR_GENERATED_TOKEN",
  "expires_at": "TOKEN_EXPIRATION_DATE"
}
```

### Failed login

Response: `401 Unauthorized`

```json
{
  "error": "Invalid email or password"
}
```

### Missing authentication token

A request to `GET /api/courses` without an authorization header returns `401 Unauthorized`:

```json
{
  "error": "Missing bearer token"
}
```

### Resource not found

A request for a course that does not exist or does not belong to the student returns `404 Not Found`:

```json
{
  "error": "Course not found"
}
```

## Browser-based testing

The HTML and JavaScript testing page is available at:

```text
http://localhost:8080/test.html
```

It sends requests for registration, login, logout, courses, and assignments and displays HTTP status codes and JSON responses.

## Automated acceptance tests

The test suite is at `tests/acceptance.php`. Run it against the active Docker environment:

```bash
cd code
docker compose exec php php ../tests/acceptance.php
```

The suite checks authentication, course and assignment CRUD operations, validation, missing and invalid tokens, logout and revoked tokens, and cross-student ownership.

## Database structure

| Table | Purpose |
|---|---|
| `users` | Student account information |
| `courses` | Courses associated with students |
| `assignments` | Assignments and grades |
| `api_tokens` | Hashed bearer tokens and expiration dates |

The schema is in `code/database/schema.sql`. The PHP database connection is configured in `code/config/database.php`.

Create `code/.env` from `code/.env.example` to configure the database name, application user, and passwords. Do not commit the real `.env` file.

## Security features

- Passwords use PHP password hashing.
- Database queries use prepared statements.
- Login generates a secure random bearer token.
- Only the SHA-256 hash of a token is stored.
- Tokens expire after 24 hours.
- Logout revokes the active token.
- Missing, invalid, expired, and revoked tokens are rejected.
- Students can access only their own courses and assignments.
