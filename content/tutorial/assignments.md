+++
title = "Assignment Endpoints"
description = "Create, retrieve, update, and delete assignments and grades"
weight = 40
+++

All assignment endpoints require an authentication token.

## Retrieve all assignments

**GET** `/api/assignments`

```json
{
  "assignments": [
    {
      "id": 1,
      "course_id": 1,
      "title": "Programming Assignment 1",
      "description": "Introduction to PHP",
      "due_date": "2026-12-15",
      "grade": "85.00"
    }
  ]
}
```

If no assignments are available, the response contains an empty array.

## Retrieve one assignment

**GET** `/api/assignments/{id}`

```json
{
  "assignment": {
    "id": 1,
    "course_id": 1,
    "title": "Programming Assignment 1",
    "description": "Introduction to PHP",
    "due_date": "2026-12-15",
    "grade": "85.00"
  }
}
```

## Create an assignment

**POST** `/api/assignments`

```json
{
  "course_id": 1,
  "title": "Programming Assignment 1",
  "description": "Introduction to PHP",
  "due_date": "2026-12-15",
  "grade": 85
}
```

Successful response: `201 Created`

```json
{
  "message": "Assignment created successfully",
  "assignment_id": 1
}
```

The course must belong to the authenticated student. The optional grade must be a number from 0 to 100 or `null`.

## Update an assignment

**PUT** `/api/assignments/{id}`

```json
{
  "title": "Programming Assignment 1 - Updated",
  "description": "Updated PHP assignment",
  "due_date": "2026-12-20",
  "grade": 92
}
```

Successful response: `200 OK`

```json
{
  "message": "Assignment updated successfully"
}
```

## Delete an assignment

**DELETE** `/api/assignments/{id}`

Successful response: `204 No Content`.
