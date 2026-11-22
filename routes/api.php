<?php

use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::pattern('student', '[0-9]+');

Route::apiResource('students', StudentController::class)->names('api.students');
