<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Middleware\BearerTokenMiddleware;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(BearerTokenMiddleware::class)->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/courses', [CourseController::class, 'index']);
    Route::post('/courses', [CourseController::class, 'store']);
    Route::get('/courses/{id}', [CourseController::class, 'show'])->whereNumber('id');
    Route::put('/courses/{id}', [CourseController::class, 'update'])->whereNumber('id');
    Route::delete('/courses/{id}', [CourseController::class, 'destroy'])->whereNumber('id');

    Route::get('/assignments', [AssignmentController::class, 'index']);
    Route::post('/assignments', [AssignmentController::class, 'store']);
    Route::get('/assignments/{id}', [AssignmentController::class, 'show'])->whereNumber('id');
    Route::put('/assignments/{id}', [AssignmentController::class, 'update'])->whereNumber('id');
    Route::delete('/assignments/{id}', [AssignmentController::class, 'destroy'])->whereNumber('id');
});
