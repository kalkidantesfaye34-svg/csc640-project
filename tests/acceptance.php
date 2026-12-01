<?php

// Acceptance tests for the Student Course Management REST API.
// Laravel is the default target; Stage 1 can be selected with TEST_IMPLEMENTATION=stage1.
// docker compose exec php php tests/acceptance.php

$testImplementation = getenv('TEST_IMPLEMENTATION') ?: 'laravel';
$apiBaseUrl = getenv('API_BASE_URL');

$usersTable = 'users';
$tokensTable = 'api_tokens';

if ($testImplementation === 'laravel') {
    $apiUrl = rtrim($apiBaseUrl ?: 'http://nginx/api', '/');
    $laravelAppPath = getenv('LARAVEL_APP_PATH') ?: __DIR__ . '/../code/laravel';
    $laravelAppPath = rtrim($laravelAppPath, '/');
    require_once $laravelAppPath . '/vendor/autoload.php';
    $laravelApp = require $laravelAppPath . '/bootstrap/app.php';
    $laravelApp->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
} elseif ($testImplementation === 'stage1') {
    if ($apiBaseUrl === false || trim($apiBaseUrl) === '') {
        throw new InvalidArgumentException('API_BASE_URL is required for Stage 1 acceptance tests');
    }

    $apiUrl = rtrim($apiBaseUrl, '/');
    require __DIR__ . '/../code/config/database.php';
} else {
    throw new InvalidArgumentException('TEST_IMPLEMENTATION must be "laravel" or "stage1"');
}
$passed = 0;
$failed = 0;

/**
 * Send an HTTP request to the API and return its status and decoded JSON.
 */
function sendRequest($path, $method = 'GET', $data = null, $token = null, $rawJson = null)
{
    global $apiUrl;

    $headers = ['Content-Type: application/json'];

    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $options = [
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'timeout' => 10
        ]
    ];

    if ($rawJson !== null) {
        $options['http']['content'] = $rawJson;
    } elseif ($data !== null) {
        $json = json_encode($data);

        if ($json === false) {
            return [
                'status' => 0,
                'data' => null,
                'raw' => 'Could not encode request JSON'
            ];
        }

        $options['http']['content'] = $json;
    }

    $context = stream_context_create($options);

    $responseText = @file_get_contents(
        $apiUrl . $path,
        false,
        $context
    );

    $statusCode = 0;

    $responseHeaders = function_exists('http_get_last_response_headers')
        ? http_get_last_response_headers()
        : ($http_response_header ?? []);

    if (
        isset($responseHeaders[0]) &&
        preg_match('/\s(\d{3})\s/', $responseHeaders[0], $matches)
    ) {
        $statusCode = (int) $matches[1];
    }

    return [
        'status' => $statusCode,
        'data' => json_decode($responseText ?: '', true),
        'raw' => $responseText
    ];
}

/**
 * Print and count one test result.
 */
function checkTest($name, $condition)
{
    global $passed, $failed;

    if ($condition) {
        echo "PASS: " . $name . PHP_EOL;
        $passed++;
    } else {
        echo "FAIL: " . $name . PHP_EOL;
        $failed++;
    }
}

/**
 * Check whether a list contains a record with the requested ID.
 */
function listContainsId($records, $id)
{
    if (!is_array($records)) {
        return false;
    }

    foreach ($records as $record) {
        if (
            is_array($record) &&
            isset($record['id']) &&
            (int) $record['id'] === (int) $id
        ) {
            return true;
        }
    }

    return false;
}

/**
 * Compare a numeric grade whether MySQL returns a string or number.
 */
function gradeEquals($actual, $expected)
{
    return is_numeric($actual) &&
        abs((float) $actual - (float) $expected) < 0.001;
}

// Generate unique test data so the script can run repeatedly.
$randomNumber = bin2hex(random_bytes(4));

$email = 'acceptance' . $randomNumber . '@example.com';
$password = 'TestStudent123!';

echo PHP_EOL . "Starting Student Course Management API acceptance tests..." . PHP_EOL;


// --------------------------------------------------
// TEST 1: STUDENT REGISTRATION
// --------------------------------------------------

$registration = sendRequest(
    '/register',
    'POST',
    [
        'name' => 'Acceptance Test Student',
        'email' => $email,
        'password' => $password
    ]
);

checkTest(
    'POST /api/register - Register a student successfully',
    $registration['status'] === 201 &&
    is_array($registration['data']) &&
    !isset($registration['data']['password']) &&
    !isset($registration['data']['password_hash'])
);

if ($registration['status'] !== 201) {
    echo "\nREGISTRATION DEBUG:\n";
    echo "HTTP Status: " . $registration['status'] . "\n";
    echo "Response: " . $registration['raw'] . "\n";
}

// Registration validation and duplicate-email failures.
$missingRegistrationFields = sendRequest(
    '/register',
    'POST',
    ['name' => 'Missing Fields Student']
);

checkTest(
    'POST /api/register - Missing required fields return 400',
    $missingRegistrationFields['status'] === 400
);

$invalidRegistrationEmail = sendRequest(
    '/register',
    'POST',
    [
        'name' => 'Invalid Email Student',
        'email' => 'not-an-email',
        'password' => $password
    ]
);

checkTest(
    'POST /api/register - Invalid email format returns 400',
    $invalidRegistrationEmail['status'] === 400
);

$duplicateRegistration = sendRequest(
    '/register',
    'POST',
    [
        'name' => 'Duplicate Student',
        'email' => $email,
        'password' => $password
    ]
);

checkTest(
    'POST /api/register - Duplicate email returns 409',
    $duplicateRegistration['status'] === 409
);

$malformedRegistration = sendRequest(
    '/register',
    'POST',
    null,
    null,
    '{invalid-json'
);

checkTest(
    'POST /api/register - Malformed JSON returns 400',
    $malformedRegistration['status'] === 400
);


// --------------------------------------------------
// TEST 2: STUDENT LOGIN
// --------------------------------------------------

$login = sendRequest(
    '/login',
    'POST',
    [
        'email' => $email,
        'password' => $password
    ]
);

checkTest(
    'POST /api/login - Login returns a usable bearer token',
    $login['status'] === 200 &&
    is_array($login['data']) &&
    !empty($login['data']['token']) &&
    !empty($login['data']['expires_at']) &&
    (
        !isset($login['data']['token_type']) ||
        strtolower($login['data']['token_type']) === 'bearer'
    )
);

if ($login['status'] !== 200) {
    echo "\nLOGIN DEBUG:\n";
    echo "HTTP Status: " . $login['status'] . "\n";
    echo "Response: " . $login['raw'] . "\n";
}

$token = $login['data']['token'] ?? '';

if ($token === '') {
    echo PHP_EOL . "Login failed; protected endpoint tests cannot continue." . PHP_EOL;
    exit(1);
}

$missingLoginFields = sendRequest(
    '/login',
    'POST',
    ['email' => $email]
);

checkTest(
    'POST /api/login - Missing password returns 400',
    $missingLoginFields['status'] === 400
);

$wrongPassword = sendRequest(
    '/login',
    'POST',
    [
        'email' => $email,
        'password' => 'IncorrectPassword123!'
    ]
);

checkTest(
    'POST /api/login - Incorrect password returns 401',
    $wrongPassword['status'] === 401
);

$unknownEmail = sendRequest(
    '/login',
    'POST',
    [
        'email' => 'unknown-' . $randomNumber . '@example.com',
        'password' => $password
    ]
);

checkTest(
    'POST /api/login - Unknown email returns 401',
    $unknownEmail['status'] === 401
);

$malformedLogin = sendRequest(
    '/login',
    'POST',
    null,
    null,
    '{invalid-json'
);

checkTest(
    'POST /api/login - Malformed JSON returns 400',
    $malformedLogin['status'] === 400
);

$otherEmail = 'acceptance-other-' . $randomNumber . '@example.com';
$otherRegistration = sendRequest(
    '/register',
    'POST',
    [
        'name' => 'Other Acceptance Student',
        'email' => $otherEmail,
        'password' => $password
    ]
);

$otherLogin = sendRequest(
    '/login',
    'POST',
    [
        'email' => $otherEmail,
        'password' => $password
    ]
);

$otherToken = $otherLogin['data']['token'] ?? '';

checkTest(
    'Cross-user setup - Register and log in a second student',
    $otherRegistration['status'] === 201 &&
    $otherLogin['status'] === 200 &&
    $otherToken !== ''
);

if ($otherToken === '') {
    echo PHP_EOL . "Second-user login failed; ownership tests cannot continue." . PHP_EOL;
    exit(1);
}


// --------------------------------------------------
// TEST 3: COURSE CREATION
// --------------------------------------------------

$courseCreation = sendRequest(
    '/courses',
    'POST',
    [
        'course_name' => 'Acceptance Test Course',
        'course_code' => 'TEST100'
    ],
    $token
);

$courseId = $courseCreation['data']['course_id'] ?? null;

checkTest(
    'POST /api/courses - Create a course and receive its ID',
    $courseCreation['status'] === 201 &&
    !empty($courseId)
);

if (!$courseId) {
    echo PHP_EOL . "Course creation failed; remaining resource tests cannot continue." . PHP_EOL;
    exit(1);
}

$missingCourseName = sendRequest(
    '/courses',
    'POST',
    ['course_code' => 'MISSING'],
    $token
);

checkTest(
    'POST /api/courses - Missing course name returns 400',
    $missingCourseName['status'] === 400
);

$invalidCourseCode = sendRequest(
    '/courses',
    'POST',
    [
        'course_name' => 'Invalid Course',
        'course_code' => 12345
    ],
    $token
);

checkTest(
    'POST /api/courses - Invalid course code type returns 400',
    $invalidCourseCode['status'] === 400
);

$malformedCourse = sendRequest(
    '/courses',
    'POST',
    null,
    $token,
    '{invalid-json'
);

checkTest(
    'POST /api/courses - Malformed JSON returns 400',
    $malformedCourse['status'] === 400
);


// --------------------------------------------------
// TEST 4: ASSIGNMENT CREATION
// --------------------------------------------------

$assignmentCreation = sendRequest(
    '/assignments',
    'POST',
    [
        'course_id' => (int) $courseId,
        'title' => 'Acceptance Test Assignment',
        'description' => 'Testing assignment creation',
        'due_date' => '2026-12-15',
        'grade' => 85
    ],
    $token
);

$assignmentId = $assignmentCreation['data']['assignment_id'] ?? null;

checkTest(
    'POST /api/assignments - Create an assignment and receive its ID',
    $assignmentCreation['status'] === 201 &&
    !empty($assignmentId)
);

if (!$assignmentId) {
    echo PHP_EOL . "Assignment creation failed; remaining resource tests cannot continue." . PHP_EOL;
    exit(1);
}

$missingAssignmentFields = sendRequest(
    '/assignments',
    'POST',
    ['course_id' => (int) $courseId],
    $token
);

checkTest(
    'POST /api/assignments - Missing title returns 400',
    $missingAssignmentFields['status'] === 400
);

$invalidAssignmentCourse = sendRequest(
    '/assignments',
    'POST',
    [
        'course_id' => 99999999,
        'title' => 'Invalid Course Assignment'
    ],
    $token
);

checkTest(
    'POST /api/assignments - Nonexistent course returns 400',
    $invalidAssignmentCourse['status'] === 400
);

$invalidDueDate = sendRequest(
    '/assignments',
    'POST',
    [
        'course_id' => (int) $courseId,
        'title' => 'Invalid Due Date Assignment',
        'due_date' => '12/15/2026'
    ],
    $token
);

checkTest(
    'POST /api/assignments - Invalid due date returns 400',
    $invalidDueDate['status'] === 400
);

$invalidGrade = sendRequest(
    '/assignments',
    'POST',
    [
        'course_id' => (int) $courseId,
        'title' => 'Invalid Grade Assignment',
        'grade' => 101
    ],
    $token
);

checkTest(
    'POST /api/assignments - Grade outside 0-100 returns 400',
    $invalidGrade['status'] === 400
);

$malformedAssignment = sendRequest(
    '/assignments',
    'POST',
    null,
    $token,
    '{invalid-json'
);

checkTest(
    'POST /api/assignments - Malformed JSON returns 400',
    $malformedAssignment['status'] === 400
);


// --------------------------------------------------
// TEST 5: RETRIEVE ALL COURSES
// --------------------------------------------------

$allCourses = sendRequest(
    '/courses',
    'GET',
    null,
    $token
);

$courseList = $allCourses['data']['courses'] ?? [];

checkTest(
    'GET /api/courses - List includes the newly created course',
    $allCourses['status'] === 200 &&
    listContainsId($courseList, $courseId)
);


// --------------------------------------------------
// TEST 6: RETRIEVE ONE COURSE
// --------------------------------------------------

$oneCourse = sendRequest(
    '/courses/' . $courseId,
    'GET',
    null,
    $token
);

$courseRecord = $oneCourse['data']['course'] ?? [];

checkTest(
    'GET /api/courses/{id} - Returns the requested course details',
    $oneCourse['status'] === 200 &&
    is_array($courseRecord) &&
    isset($courseRecord['id']) &&
    (int) $courseRecord['id'] === (int) $courseId &&
    ($courseRecord['course_name'] ?? null) === 'Acceptance Test Course' &&
    ($courseRecord['course_code'] ?? null) === 'TEST100'
);


// --------------------------------------------------
// TEST 7: UPDATE A COURSE
// --------------------------------------------------

$courseUpdate = sendRequest(
    '/courses/' . $courseId,
    'PUT',
    [
        'course_name' => 'Updated Acceptance Test Course',
        'course_code' => 'TEST200'
    ],
    $token
);

// Verify that the update was actually saved.
$updatedCourseRead = sendRequest(
    '/courses/' . $courseId,
    'GET',
    null,
    $token
);

$updatedCourse = $updatedCourseRead['data']['course'] ?? [];

checkTest(
    'PUT /api/courses/{id} - Update persists the new course name and code',
    $courseUpdate['status'] === 200 &&
    $updatedCourseRead['status'] === 200 &&
    ($updatedCourse['course_name'] ?? null) === 'Updated Acceptance Test Course' &&
    ($updatedCourse['course_code'] ?? null) === 'TEST200'
);

$courseEmptyUpdate = sendRequest(
    '/courses/' . $courseId,
    'PUT',
    ['course_name' => ''],
    $token
);

checkTest(
    'PUT /api/courses/{id} - Empty course name returns 400',
    $courseEmptyUpdate['status'] === 400
);

$courseNoFieldsUpdate = sendRequest(
    '/courses/' . $courseId,
    'PUT',
    ['unrecognized_field' => 'value'],
    $token
);

checkTest(
    'PUT /api/courses/{id} - No valid update fields returns 400',
    $courseNoFieldsUpdate['status'] === 400
);

$missingCourseUpdate = sendRequest(
    '/courses/99999999',
    'PUT',
    ['course_name' => 'Missing Course'],
    $token
);

checkTest(
    'PUT /api/courses/{id} - Nonexistent course returns 404',
    $missingCourseUpdate['status'] === 404
);

$crossUserCourseRead = sendRequest(
    '/courses/' . $courseId,
    'GET',
    null,
    $otherToken
);

$crossUserCourseUpdate = sendRequest(
    '/courses/' . $courseId,
    'PUT',
    ['course_name' => 'Cross-user overwrite'],
    $otherToken
);

$crossUserCourseDelete = sendRequest(
    '/courses/' . $courseId,
    'DELETE',
    null,
    $otherToken
);

checkTest(
    'Course ownership - Another student cannot read, update, or delete the course',
    $crossUserCourseRead['status'] === 404 &&
    $crossUserCourseUpdate['status'] === 404 &&
    $crossUserCourseDelete['status'] === 404
);


// --------------------------------------------------
// TEST 8: RETRIEVE ALL ASSIGNMENTS
// --------------------------------------------------

$allAssignments = sendRequest(
    '/assignments',
    'GET',
    null,
    $token
);

$assignmentList = $allAssignments['data']['assignments'] ?? [];

checkTest(
    'GET /api/assignments - List includes the newly created assignment',
    $allAssignments['status'] === 200 &&
    listContainsId($assignmentList, $assignmentId)
);


// --------------------------------------------------
// TEST 9: RETRIEVE ONE ASSIGNMENT
// --------------------------------------------------

$oneAssignment = sendRequest(
    '/assignments/' . $assignmentId,
    'GET',
    null,
    $token
);

$assignmentRecord = $oneAssignment['data']['assignment'] ?? [];

checkTest(
    'GET /api/assignments/{id} - Returns the requested assignment details',
    $oneAssignment['status'] === 200 &&
    is_array($assignmentRecord) &&
    isset($assignmentRecord['id']) &&
    (int) $assignmentRecord['id'] === (int) $assignmentId &&
    ($assignmentRecord['title'] ?? null) === 'Acceptance Test Assignment' &&
    gradeEquals($assignmentRecord['grade'] ?? null, 85)
);


// --------------------------------------------------
// TEST 10: UPDATE AN ASSIGNMENT AND ITS GRADE
// --------------------------------------------------

$assignmentUpdate = sendRequest(
    '/assignments/' . $assignmentId,
    'PUT',
    [
        'title' => 'Updated Acceptance Test Assignment',
        'grade' => 92
    ],
    $token
);

// Verify that the updated title and grade were saved.
$updatedAssignmentRead = sendRequest(
    '/assignments/' . $assignmentId,
    'GET',
    null,
    $token
);

$updatedAssignment = $updatedAssignmentRead['data']['assignment'] ?? [];

checkTest(
    'PUT /api/assignments/{id} - Updated title and grade are saved',
    $assignmentUpdate['status'] === 200 &&
    $updatedAssignmentRead['status'] === 200 &&
    ($updatedAssignment['title'] ?? null) === 'Updated Acceptance Test Assignment' &&
    gradeEquals($updatedAssignment['grade'] ?? null, 92)
);

$assignmentEmptyUpdate = sendRequest(
    '/assignments/' . $assignmentId,
    'PUT',
    ['title' => ''],
    $token
);

checkTest(
    'PUT /api/assignments/{id} - Empty title returns 400',
    $assignmentEmptyUpdate['status'] === 400
);

$assignmentInvalidUpdate = sendRequest(
    '/assignments/' . $assignmentId,
    'PUT',
    [
        'due_date' => 'tomorrow',
        'grade' => 150
    ],
    $token
);

checkTest(
    'PUT /api/assignments/{id} - Invalid date and grade return 400',
    $assignmentInvalidUpdate['status'] === 400
);

$assignmentNoFieldsUpdate = sendRequest(
    '/assignments/' . $assignmentId,
    'PUT',
    ['unrecognized_field' => 'value'],
    $token
);

checkTest(
    'PUT /api/assignments/{id} - No valid update fields returns 400',
    $assignmentNoFieldsUpdate['status'] === 400
);

$missingAssignmentUpdate = sendRequest(
    '/assignments/99999999',
    'PUT',
    ['title' => 'Missing Assignment'],
    $token
);

checkTest(
    'PUT /api/assignments/{id} - Nonexistent assignment returns 404',
    $missingAssignmentUpdate['status'] === 404
);

$crossUserAssignmentRead = sendRequest(
    '/assignments/' . $assignmentId,
    'GET',
    null,
    $otherToken
);

$crossUserAssignmentUpdate = sendRequest(
    '/assignments/' . $assignmentId,
    'PUT',
    ['title' => 'Cross-user overwrite'],
    $otherToken
);

$crossUserAssignmentDelete = sendRequest(
    '/assignments/' . $assignmentId,
    'DELETE',
    null,
    $otherToken
);

checkTest(
    'Assignment ownership - Another student cannot read, update, or delete the assignment',
    $crossUserAssignmentRead['status'] === 404 &&
    $crossUserAssignmentUpdate['status'] === 404 &&
    $crossUserAssignmentDelete['status'] === 404
);


// --------------------------------------------------
// TEST 11: DELETE AN ASSIGNMENT
// --------------------------------------------------

$assignmentDelete = sendRequest(
    '/assignments/' . $assignmentId,
    'DELETE',
    null,
    $token
);

$deletedAssignmentRead = sendRequest(
    '/assignments/' . $assignmentId,
    'GET',
    null,
    $token
);

checkTest(
    'DELETE /api/assignments/{id} - Delete succeeds with 204 and later GET returns 404',
    $assignmentDelete['status'] === 204 &&
    trim($assignmentDelete['raw']) === '' &&
    $deletedAssignmentRead['status'] === 404
);


// --------------------------------------------------
// TEST 12: DELETE A COURSE
// --------------------------------------------------

$courseDelete = sendRequest(
    '/courses/' . $courseId,
    'DELETE',
    null,
    $token
);

$deletedCourseRead = sendRequest(
    '/courses/' . $courseId,
    'GET',
    null,
    $token
);

checkTest(
    'DELETE /api/courses/{id} - Delete succeeds with 204 and later GET returns 404',
    $courseDelete['status'] === 204 &&
    trim($courseDelete['raw']) === '' &&
    $deletedCourseRead['status'] === 404
);


// --------------------------------------------------
// SECURITY TESTS: MISSING AND INVALID TOKENS
// --------------------------------------------------

$protectedRoutes = [
    ['GET', '/courses'],
    ['GET', '/courses/99999999'],
    ['POST', '/courses'],
    ['PUT', '/courses/99999999'],
    ['DELETE', '/courses/99999999'],
    ['GET', '/assignments'],
    ['GET', '/assignments/99999999'],
    ['POST', '/assignments'],
    ['PUT', '/assignments/99999999'],
    ['DELETE', '/assignments/99999999'],
    ['POST', '/logout']
];

foreach ($protectedRoutes as $route) {

    $method = $route[0];
    $path = $route[1];

    // Test without a bearer token.
    $missingToken = sendRequest(
        $path,
        $method
    );

    checkTest(
        $method . ' ' . $path . ' - Reject missing bearer token with 401',
        $missingToken['status'] === 401
    );

    // Test with an invalid bearer token.
    $invalidToken = sendRequest(
        $path,
        $method,
        null,
        'this-is-an-invalid-token'
    );

    checkTest(
        $method . ' ' . $path . ' - Reject invalid bearer token with 403',
        $invalidToken['status'] === 403
    );
}


// --------------------------------------------------
// EXPIRED TOKEN TEST
// --------------------------------------------------

$expiredToken = bin2hex(random_bytes(32));
$expiredTokenHash = hash('sha256', $expiredToken);
$testUserId = null;

// Find the acceptance-test student's database ID.
if ($testImplementation === 'laravel') {
    $testUserId = \App\Models\User::query()
        ->where('email', $email)
        ->value('id');
} else {
    $userStatement = $pdo->prepare(
        "SELECT id FROM {$usersTable} WHERE email = :email"
    );
    $userStatement->execute(['email' => $email]);
    $testUser = $userStatement->fetch(PDO::FETCH_ASSOC);
    $testUserId = $testUser['id'] ?? null;
}

if ($testUserId === null) {
    echo "Could not find the acceptance-test user for expired-token test." . PHP_EOL;
    exit(1);
}

if ($testImplementation === 'laravel') {
    \App\Models\ApiToken::create([
        'user_id' => $testUserId,
        'token_hash' => $expiredTokenHash,
        'expires_at' => now()->subDay(),
    ]);
} else {
    $tokenStatement = $pdo->prepare(
        "INSERT INTO {$tokensTable} (user_id, token_hash, expires_at)
         VALUES (:user_id, :token_hash, DATE_SUB(NOW(), INTERVAL 1 DAY))"
    );
    $tokenStatement->execute([
        'user_id' => (int) $testUserId,
        'token_hash' => $expiredTokenHash,
    ]);
}

$expiredRequest = sendRequest(
    '/courses',
    'GET',
    null,
    $expiredToken
);

checkTest(
    'Reject an expired bearer token with 403',
    $expiredRequest['status'] === 403
);


// --------------------------------------------------
// FAILURE TESTS: NONEXISTENT RESOURCES
// --------------------------------------------------

$missingCourse = sendRequest(
    '/courses/99999999',
    'GET',
    null,
    $token
);

checkTest(
    'GET /api/courses/{id} - Return 404 for a nonexistent course',
    $missingCourse['status'] === 404
);

$missingAssignment = sendRequest(
    '/assignments/99999999',
    'GET',
    null,
    $token
);

checkTest(
    'GET /api/assignments/{id} - Return 404 for a nonexistent assignment',
    $missingAssignment['status'] === 404
);

$missingCourseDelete = sendRequest(
    '/courses/99999999',
    'DELETE',
    null,
    $token
);

checkTest(
    'DELETE /api/courses/{id} - Return 404 for a nonexistent course',
    $missingCourseDelete['status'] === 404
);

$missingAssignmentDelete = sendRequest(
    '/assignments/99999999',
    'DELETE',
    null,
    $token
);

checkTest(
    'DELETE /api/assignments/{id} - Return 404 for a nonexistent assignment',
    $missingAssignmentDelete['status'] === 404
);

$unknownEndpoint = sendRequest(
    '/this-endpoint-does-not-exist',
    'GET'
);

checkTest(
    'Unknown endpoint - Return 404',
    $unknownEndpoint['status'] === 404
);

$logout = sendRequest(
    '/logout',
    'POST',
    null,
    $token
);

checkTest(
    'POST /api/logout - Revoke the current token with 204 and no response body',
    $logout['status'] === 204 &&
    trim($logout['raw']) === ''
);

$requestWithRevokedToken = sendRequest(
    '/courses',
    'GET',
    null,
    $token
);

checkTest(
    'POST /api/logout - Revoked token can no longer access protected endpoints',
    $requestWithRevokedToken['status'] === 403
);


// --------------------------------------------------
// FINAL RESULTS
// --------------------------------------------------

echo PHP_EOL;

echo "====================================" . PHP_EOL;
echo "       ACCEPTANCE TEST RESULTS      " . PHP_EOL;
echo "====================================" . PHP_EOL;

echo "Passed: " . $passed . PHP_EOL;
echo "Failed: " . $failed . PHP_EOL;
echo "Total:  " . ($passed + $failed) . PHP_EOL;

if ($failed === 0) {
    echo PHP_EOL . "ALL ACCEPTANCE TESTS PASSED!" . PHP_EOL;
} else {
    echo PHP_EOL . "SOME TESTS FAILED. Review the results." . PHP_EOL;
    exit(1);
}

?>

