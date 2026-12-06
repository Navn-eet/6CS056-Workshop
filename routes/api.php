<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::pattern('student', '[0-9]+');
Route::pattern('course', '[0-9]+');

Route::apiResource('students', StudentController::class)->names('api.students');

Route::apiResource('courses', CourseController::class)
    ->only(['index', 'show'])
    ->names('api.courses');

Route::apiResource('courses', CourseController::class)
    ->only(['store', 'update', 'destroy'])
    ->names('api.courses')
    ->middleware('auth:sanctum');
