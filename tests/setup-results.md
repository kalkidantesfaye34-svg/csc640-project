# Setup and Acceptance Test Results

**Run date:** 2026-12-10 23:18 UTC

```text
PASS: POST /api/register - Register a student successfully
PASS: POST /api/register - Missing required fields return 400
PASS: POST /api/register - Invalid email format returns 400
PASS: POST /api/register - Duplicate email returns 409
PASS: POST /api/register - Malformed JSON returns 400
PASS: POST /api/login - Login returns a usable bearer token
PASS: POST /api/login - Missing password returns 400
PASS: POST /api/login - Incorrect password returns 401
PASS: POST /api/login - Unknown email returns 401
PASS: POST /api/login - Malformed JSON returns 400
PASS: Cross-user setup - Register and log in a second student
PASS: POST /api/courses - Create a course and receive its ID
PASS: POST /api/courses - Missing course name returns 400
PASS: POST /api/courses - Invalid course code type returns 400
PASS: POST /api/courses - Malformed JSON returns 400
PASS: POST /api/assignments - Create an assignment and receive its ID
PASS: POST /api/assignments - Missing title returns 400
PASS: POST /api/assignments - Nonexistent course returns 400
PASS: POST /api/assignments - Invalid due date returns 400
PASS: POST /api/assignments - Grade outside 0-100 returns 400
PASS: POST /api/assignments - Malformed JSON returns 400
PASS: GET /api/courses - List includes the newly created course
PASS: GET /api/courses/{id} - Returns the requested course details
PASS: PUT /api/courses/{id} - Update persists the new course name and code
PASS: PUT /api/courses/{id} - Empty course name returns 400
PASS: PUT /api/courses/{id} - No valid update fields returns 400
PASS: PUT /api/courses/{id} - Nonexistent course returns 404
PASS: Course ownership - Another student cannot read, update, or delete the course
PASS: GET /api/assignments - List includes the newly created assignment
PASS: GET /api/assignments/{id} - Returns the requested assignment details
PASS: PUT /api/assignments/{id} - Updated title and grade are saved
PASS: PUT /api/assignments/{id} - Empty title returns 400
PASS: PUT /api/assignments/{id} - Invalid date and grade return 400
PASS: PUT /api/assignments/{id} - No valid update fields returns 400
PASS: PUT /api/assignments/{id} - Nonexistent assignment returns 404
PASS: Assignment ownership - Another student cannot read, update, or delete the assignment
PASS: DELETE /api/assignments/{id} - Delete succeeds with 204 and later GET returns 404
PASS: DELETE /api/courses/{id} - Delete succeeds with 204 and later GET returns 404
PASS: GET /courses - Reject missing bearer token with 401
PASS: GET /courses - Reject invalid bearer token with 403
PASS: GET /courses/99999999 - Reject missing bearer token with 401
PASS: GET /courses/99999999 - Reject invalid bearer token with 403
PASS: POST /courses - Reject missing bearer token with 401
PASS: POST /courses - Reject invalid bearer token with 403
PASS: PUT /courses/99999999 - Reject missing bearer token with 401
PASS: PUT /courses/99999999 - Reject invalid bearer token with 403
PASS: DELETE /courses/99999999 - Reject missing bearer token with 401
PASS: DELETE /courses/99999999 - Reject invalid bearer token with 403
PASS: GET /assignments - Reject missing bearer token with 401
PASS: GET /assignments - Reject invalid bearer token with 403
PASS: GET /assignments/99999999 - Reject missing bearer token with 401
PASS: GET /assignments/99999999 - Reject invalid bearer token with 403
PASS: POST /assignments - Reject missing bearer token with 401
PASS: POST /assignments - Reject invalid bearer token with 403
PASS: PUT /assignments/99999999 - Reject missing bearer token with 401
PASS: PUT /assignments/99999999 - Reject invalid bearer token with 403
PASS: DELETE /assignments/99999999 - Reject missing bearer token with 401
PASS: DELETE /assignments/99999999 - Reject invalid bearer token with 403
PASS: POST /logout - Reject missing bearer token with 401
PASS: POST /logout - Reject invalid bearer token with 403
PASS: Reject an expired bearer token with 403
PASS: GET /api/courses/{id} - Return 404 for a nonexistent course
PASS: GET /api/assignments/{id} - Return 404 for a nonexistent assignment
PASS: DELETE /api/courses/{id} - Return 404 for a nonexistent course
PASS: DELETE /api/assignments/{id} - Return 404 for a nonexistent assignment
PASS: Unknown endpoint - Return 404
PASS: POST /api/logout - Revoke the current token with 204 and no response body
PASS: POST /api/logout - Revoked token can no longer access protected endpoints
Passed: 68
Failed: 0
Total:  68
ALL ACCEPTANCE TESTS PASSED!
```
