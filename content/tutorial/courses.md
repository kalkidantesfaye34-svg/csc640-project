+++
title = "Course Endpoints"
description = "Create, retrieve, update, and delete student courses"
weight = 30
+++

All course endpoints require an authentication token:

```http
Authorization: Bearer YOUR_TOKEN
```

The API only returns courses owned by the authenticated student.

## Retrieve all courses

**GET** `/api/courses`

```json
{
  "courses": [
    {
      "id": 1,
      "course_name": "CSC 640",
      "course_code": "CSC640",
      "created_at": "2026-11-30 12:00:00"
    }
  ]
}
```

For no courses, the response is `{"courses":[]}`.

## Retrieve one course

**GET** `/api/courses/{id}`

```json
{
  "course": {
    "id": 1,
    "course_name": "CSC 640",
    "course_code": "CSC640",
    "created_at": "2026-11-30 12:00:00"
  }
}
```

## Create a course

**POST** `/api/courses`

```json
{
  "course_name": "Introduction to Computer Science",
  "course_code": "CSC101"
}
```

Successful response: `201 Created`

```json
{
  "message": "Course created successfully",
  "course_id": 1
}
```

## Update a course

**PUT** `/api/courses/{id}`

```json
{
  "course_name": "Introduction to Computer Science II",
  "course_code": "CSC102"
}
```

Successful response: `200 OK`

```json
{
  "message": "Course updated successfully"
}
```

## Delete a course

**DELETE** `/api/courses/{id}`

Successful response: `204 No Content`. Associated assignments are removed through the database foreign-key cascade.

## Course errors

- `400` — Missing or invalid course information.
- `401` — Bearer token is missing.
- `403` — Bearer token is invalid, expired, or revoked.
- `404` — The course does not exist or does not belong to the student.
