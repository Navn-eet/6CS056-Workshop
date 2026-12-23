@extends('layouts.app')

@section('title', 'Edit Course')

@section('content')
    <div class="w-full max-w-2xl mx-auto">
        <h1 class="mb-1 text-2xl font-semibold text-gray-900">Edit Course</h1>
        <p class="mb-6 text-sm text-gray-500">Update the details of this course.</p>

        <form action="{{ route('courses.update', $course) }}" method="POST" novalidate
              class="w-full max-w-2xl rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            @include('course._form')

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Update Course</button>
                <a href="{{ route('courses.show', $course) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
            </div>
        </form>
    </div>
@endsection
