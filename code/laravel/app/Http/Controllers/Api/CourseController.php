<?php

namespace App\Http\Controllers\Api;

use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $courses = Course::where('user_id', $this->currentUserId($request))
            ->orderBy('id')
            ->get()
            ->map(fn (Course $course): array => $this->representation($course))
            ->all();

        return response()->json(['courses' => $courses]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $course = $this->ownedCourse($request, $id);

        if (! $course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        return response()->json(['course' => $this->representation($course)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);

        if (
            $data === null ||
            ! isset($data['course_name']) ||
            ! is_string($data['course_name']) ||
            trim($data['course_name']) === ''
        ) {
            return response()->json(['error' => 'Course name is required'], 400);
        }

        $courseCode = $data['course_code'] ?? null;

        if ($courseCode !== null && ! is_string($courseCode)) {
            return response()->json(['error' => 'Course code must be text or null'], 400);
        }

        $course = Course::create([
            'user_id' => $this->currentUserId($request),
            'course_name' => trim($data['course_name']),
            'course_code' => $courseCode,
        ]);

        return response()->json([
            'message' => 'Course created successfully',
            'course_id' => (int) $course->id,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $course = $this->ownedCourse($request, $id);

        if (! $course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        $data = $this->jsonBody($request);

        if ($data === null || $data === []) {
            return response()->json(['error' => 'A valid JSON request body is required'], 400);
        }

        $fields = [];

        if (array_key_exists('course_name', $data)) {
            if (! is_string($data['course_name']) || trim($data['course_name']) === '') {
                return response()->json(['error' => 'Course name cannot be empty'], 400);
            }

            $fields['course_name'] = trim($data['course_name']);
        }

        if (array_key_exists('course_code', $data)) {
            if ($data['course_code'] !== null && ! is_string($data['course_code'])) {
                return response()->json(['error' => 'Course code must be text or null'], 400);
            }

            $fields['course_code'] = $data['course_code'];
        }

        if ($fields === []) {
            return response()->json(['error' => 'No course fields provided to update'], 400);
        }

        $course->update($fields);

        return response()->json(['message' => 'Course updated successfully']);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $course = $this->ownedCourse($request, $id);

        if (! $course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        $course->delete();

        return response()->json(null, 204);
    }

    private function ownedCourse(Request $request, int $id): ?Course
    {
        return Course::where('id', $id)
            ->where('user_id', $this->currentUserId($request))
            ->first();
    }

    private function representation(Course $course): array
    {
        return [
            'id' => (int) $course->id,
            'course_name' => $course->course_name,
            'course_code' => $course->course_code,
            'created_at' => $course->getRawOriginal('created_at'),
        ];
    }
}
