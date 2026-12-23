@extends('layouts.app')

@section('title', 'Course Details')

@section('content')
    <h1 class="mb-1 text-2xl font-semibold text-gray-900">Course Details</h1>
    <p class="mb-6 text-sm text-gray-500">The full record for this course.</p>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <p class="text-sm text-gray-500">ID</p>
                <p class="font-medium text-gray-900">{{ $course->id }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Name</p>
                <p class="font-medium text-gray-900">{{ $course->name }}</p>
            </div>
            <div class="md:col-span-2">
                <p class="text-sm text-gray-500">Description</p>
                <p class="font-medium text-gray-900">{{ $course->description }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Duration</p>
                <p class="font-medium text-gray-900">{{ $course->duration }} weeks</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Fee</p>
                <p class="font-medium text-gray-900">{{ number_format($course->fee, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Difficulty</p>
                <p class="font-medium text-gray-900">{{ $course->difficulty }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Active</p>
                <p class="font-medium text-gray-900">{{ $course->is_active ? 'Yes' : 'No' }}</p>
            </div>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <a href="{{ route('courses.edit', $course) }}" class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Edit Course</a>
        <a href="{{ route('courses.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to Courses</a>
    </div>
@endsection
