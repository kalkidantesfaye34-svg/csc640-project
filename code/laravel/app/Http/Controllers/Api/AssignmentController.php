<?php

namespace App\Http\Controllers\Api;

use App\Models\Assignment;
use App\Models\Course;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $assignments = Assignment::whereHas(
            'course',
            fn ($query) => $query->where('user_id', $this->currentUserId($request))
        )
            ->orderBy('id')
            ->get()
            ->map(fn (Assignment $assignment): array => $this->representation($assignment))
            ->all();

        return response()->json(['assignments' => $assignments]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $assignment = $this->ownedAssignment($request, $id);

        if (! $assignment) {
            return response()->json(['error' => 'Assignment not found'], 404);
        }

        return response()->json(['assignment' => $this->representation($assignment)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);

        if (
            $data === null ||
            ! isset($data['course_id'], $data['title']) ||
            filter_var($data['course_id'], FILTER_VALIDATE_INT) === false ||
            (int) $data['course_id'] < 1 ||
            ! is_string($data['title']) ||
            trim($data['title']) === ''
        ) {
            return response()->json(['error' => 'A valid course_id and title are required'], 400);
        }

        $validationError = $this->optionalFieldError($data);

        if ($validationError !== null) {
            return response()->json(['error' => $validationError], 400);
        }

        $course = Course::where('id', (int) $data['course_id'])
            ->where('user_id', $this->currentUserId($request))
            ->first();

        if (! $course) {
            return response()->json(['error' => 'Course not found'], 400);
        }

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'grade' => $data['grade'] ?? null,
        ]);

        return response()->json([
            'message' => 'Assignment created successfully',
            'assignment_id' => (int) $assignment->id,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $assignment = $this->ownedAssignment($request, $id);

        if (! $assignment) {
            return response()->json(['error' => 'Assignment not found'], 404);
        }

        $data = $this->jsonBody($request);

        if ($data === null || $data === []) {
            return response()->json(['error' => 'A valid JSON request body is required'], 400);
        }

        if (
            array_key_exists('title', $data) &&
            (! is_string($data['title']) || trim($data['title']) === '')
        ) {
            return response()->json(['error' => 'Assignment title cannot be empty'], 400);
        }

        $validationError = $this->optionalFieldError($data);

        if ($validationError !== null) {
            return response()->json(['error' => $validationError], 400);
        }

        $fields = [];

        foreach (['title', 'description', 'due_date', 'grade'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[$field] = $field === 'title' ? trim($data[$field]) : $data[$field];
            }
        }

        if ($fields === []) {
            return response()->json(['error' => 'No assignment fields provided to update'], 400);
        }

        $assignment->update($fields);

        return response()->json(['message' => 'Assignment updated successfully']);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $assignment = $this->ownedAssignment($request, $id);

        if (! $assignment) {
            return response()->json(['error' => 'Assignment not found'], 404);
        }

        $assignment->delete();

        return response()->json(null, 204);
    }

    private function ownedAssignment(Request $request, int $id): ?Assignment
    {
        return Assignment::where('id', $id)
            ->whereHas(
                'course',
                fn ($query) => $query->where('user_id', $this->currentUserId($request))
            )
            ->first();
    }

    private function optionalFieldError(array $data): ?string
    {
        if (array_key_exists('description', $data) && $data['description'] !== null && ! is_string($data['description'])) {
            return 'Description must be text or null';
        }

        if (array_key_exists('due_date', $data) && ! $this->validDate($data['due_date'])) {
            return 'Due date must use YYYY-MM-DD format or null';
        }

        if (array_key_exists('grade', $data) && ! $this->validGrade($data['grade'])) {
            return 'Grade must be a number between 0 and 100, or null';
        }

        return null;
    }

    private function validDate(mixed $date): bool
    {
        if ($date === null) {
            return true;
        }

        if (! is_string($date)) {
            return false;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && ($errors === false || (
                $errors['warning_count'] === 0 &&
                $errors['error_count'] === 0
            ));
    }

    private function validGrade(mixed $grade): bool
    {
        return $grade === null || (is_numeric($grade) && $grade >= 0 && $grade <= 100);
    }

    private function representation(Assignment $assignment): array
    {
        return [
            'id' => (int) $assignment->id,
            'course_id' => (int) $assignment->course_id,
            'title' => $assignment->title,
            'description' => $assignment->description,
            'due_date' => $assignment->getRawOriginal('due_date'),
            'grade' => $assignment->getRawOriginal('grade'),
            'created_at' => $assignment->getRawOriginal('created_at'),
        ];
    }
}
