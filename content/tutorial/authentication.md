+++
title = "Authentication"
description = "Register, log in, use bearer tokens, and log out"
weight = 20
+++

The API uses bearer-token authentication to protect student information. Registration creates an account; login verifies credentials and returns a token.

Include the token in protected requests:

```http
Authorization: Bearer YOUR_TOKEN
```

Tokens expire after 24 hours. The API stores a SHA-256 hash of each token rather than the original token.

## Register a student

**POST** `/api/register`

No authentication is required.

```json
{
  "name": "Alex Student",
  "email": "alex@example.com",
  "password": "Student123!"
}
```

Successful response: `201 Created`

```json
{
  "message": "Student registered successfully",
  "user_id": 1
}
```

## Log in

**POST** `/api/login`

No authentication is required.

```json
{
  "email": "alex@example.com",
  "password": "Student123!"
}
```

Successful response: `200 OK`

```json
{
  "message": "Login successful",
  "token_type": "Bearer",
  "token": "YOUR_GENERATED_TOKEN",
  "expires_at": "TOKEN_EXPIRATION_DATE"
}
```

## Log out

**POST** `/api/logout`

Authentication is required. This revokes the token used for the request, preventing it from being used again.

```http
POST /api/logout
Authorization: Bearer YOUR_TOKEN
```

Successful response: `204 No Content`

## Authentication errors

| Status | Meaning |
|---|---|
| `400 Bad Request` | Required information is missing or invalid |
| `401 Unauthorized` | Token is missing or login credentials are incorrect |
| `403 Forbidden` | Token is malformed, invalid, expired, or revoked |
| `409 Conflict` | Email address is already registered |
| `500 Internal Server Error` | Registration failed for a server-side reason |
