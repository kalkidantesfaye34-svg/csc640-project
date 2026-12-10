# Student Course Management API

## Project Overview

The Student Course Management API lets registered students manage their own courses and assignments. All course and assignment endpoints require a bearer token.

## Authentication

### `POST /api/register`

Creates a student account. Authentication is not required.

Request:

```json
{
  "name": "Alex Student",
  "email": "alex@example.com",
  "password": "Student123!"
}
```

- `201 Created`: Returns `message` and `user_id`. Passwords and password hashes are not returned.
- `400 Bad Request`: Required values are missing or invalid, or the email address is malformed.
- `409 Conflict`: The email address is already registered.

### `POST /api/login`

Authenticates a student. Authentication is not required.

Request:

```json
{
  "email": "alex@example.com",
  "password": "Student123!"
}
```

- `200 OK`: Returns `message`, `token_type`, `token`, and `expires_at`.
- `400 Bad Request`: Email or password is missing or invalid.
- `401 Unauthorized`: Credentials are incorrect or the account does not exist.

Tokens are opaque bearer tokens, expire after 24 hours, and are stored as SHA-256 hashes.

### `POST /api/logout`

Revokes the bearer token used for the request.

- Authentication is required.
- `204 No Content`: The token was revoked; response body is empty.
- `401 Unauthorized`: The Authorization header is missing.
- `403 Forbidden`: The token is malformed, invalid, expired, or already revoked.

### Authentication for protected endpoints

Send the token in this header:

```http
Authorization: Bearer YOUR_TOKEN
```

- `401 Unauthorized`: The bearer token is missing.
- `403 Forbidden`: The token is malformed, invalid, expired, or revoked.

## Course Endpoints

Courses are private to the authenticated student. A course object contains `id`, `course_name`, `course_code`, and `created_at`.

### `GET /api/courses`

- Authentication: Required.
- `200 OK`: Returns `{ "courses": [...] }`, containing only the student's courses; the list may be empty.
- `401` / `403`: Missing or invalid authentication.

### `GET /api/courses/{id}`

- Authentication: Required.
- `200 OK`: Returns `{ "course": { ... } }` for a course owned by the student.
- `401` / `403`: Missing or invalid authentication.
- `404 Not Found`: The course does not exist or is not owned by the student.

### `POST /api/courses`

- Authentication: Required.
- Request fields: required non-empty `course_name`; optional `course_code` as text or `null`.
- `201 Created`: Returns `message` and `course_id`.
- `400 Bad Request`: Course name or course-code value is invalid.
- `401` / `403`: Missing or invalid authentication.

### `PUT /api/courses/{id}`

- Authentication: Required.
- Request fields: one or both of `course_name` and `course_code`. The name cannot be empty; the code must be text or `null`.
- `200 OK`: Returns a success `message`.
- `400 Bad Request`: The body is invalid, contains no supported fields, or contains an invalid value.
- `401` / `403`: Missing or invalid authentication.
- `404 Not Found`: The course does not exist or is not owned by the student.

### `DELETE /api/courses/{id}`

- Authentication: Required.
- `204 No Content`: The course was deleted; response body is empty. Its assignments are deleted through the database cascade.
- `401` / `403`: Missing or invalid authentication.
- `404 Not Found`: The course does not exist or is not owned by the student.

## Assignment Endpoints

Assignments are accessible only through courses owned by the authenticated student. An assignment object contains `id`, `course_id`, `title`, `description`, `due_date`, `grade`, and `created_at`.

### `GET /api/assignments`

- Authentication: Required.
- `200 OK`: Returns `{ "assignments": [...] }` for the student's courses; the list may be empty.
- `401` / `403`: Missing or invalid authentication.

### `GET /api/assignments/{id}`

- Authentication: Required.
- `200 OK`: Returns `{ "assignment": { ... } }`.
- `401` / `403`: Missing or invalid authentication.
- `404 Not Found`: The assignment does not exist or is not accessible to the student.

### `POST /api/assignments`

- Authentication: Required.
- Required request fields: positive integer `course_id` and non-empty `title`.
- Optional fields: `description` as text or `null`; `due_date` in `YYYY-MM-DD` format or `null`; `grade` from 0 to 100 or `null`.
- `201 Created`: Returns `message` and `assignment_id`.
- `400 Bad Request`: Required fields or optional values are invalid, or the course does not exist or is not owned by the student.
- `401` / `403`: Missing or invalid authentication.

### `PUT /api/assignments/{id}`

- Authentication: Required.
- Request fields: one or more of `title`, `description`, `due_date`, and `grade`. Values follow the same constraints as assignment creation.
- `200 OK`: Returns a success `message`.
- `400 Bad Request`: The body is invalid, contains no supported fields, or contains an invalid value.
- `401` / `403`: Missing or invalid authentication.
- `404 Not Found`: The assignment does not exist or is not accessible to the student.

### `DELETE /api/assignments/{id}`

- Authentication: Required.
- `204 No Content`: The assignment was deleted; response body is empty.
- `401` / `403`: Missing or invalid authentication.
- `404 Not Found`: The assignment does not exist or is not accessible to the student.

## Other Responses

- `404 Not Found`: The requested endpoint does not exist.
- `500 Internal Server Error`: A database or server-side operation failed.

## Actual Test Results

The latest run of `tests/acceptance.php` against the active API passed **68 checks with 0 failures**. The run summary is recorded in [`tests/setup-results.md`](./tests/setup-results.md).
