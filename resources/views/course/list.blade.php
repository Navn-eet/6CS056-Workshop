@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <h1 class="mb-1 text-2xl font-semibold text-gray-900">Courses</h1>
    <p class="mb-6 text-sm text-gray-500">Browse the course catalogue, search by name, and manage each course.</p>

    <div class="list-toolbar mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="form-group">
            <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
            <input
                type="search"
                id="course-search"
                placeholder="Search by course name..."
                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none sm:w-64"
            >
        </div>

        <a href="{{ route('courses.create') }}" class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Create Course</a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="w-full min-w-[700px] divide-y divide-gray-200 text-left text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 font-medium text-gray-600">ID</th>
                    <th class="px-4 py-3 font-medium text-gray-600">Name</th>
                    <th class="px-4 py-3 font-medium text-gray-600">Duration</th>
                    <th class="px-4 py-3 font-medium text-gray-600">Fee</th>
                    <th class="px-4 py-3 font-medium text-gray-600">Difficulty</th>
                    <th class="px-4 py-3 font-medium text-gray-600">Active</th>
                    <th class="px-4 py-3 font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody id="course-results" class="divide-y divide-gray-200">
                @forelse($courses as $course)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-700">{{ $course->id }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $course->name }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $course->duration }} weeks</td>
                        <td class="px-4 py-3 text-gray-700">{{ number_format($course->fee, 2) }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $course->difficulty }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                        <td class="flex flex-wrap items-center gap-3 px-4 py-3">
                            <a href="{{ route('courses.show', $course) }}" class="text-blue-600 hover:underline">View</a>
                            <a href="{{ route('courses.edit', $course) }}" class="text-blue-600 hover:underline">Edit</a>
                            <x-delete-form :action="route('courses.destroy', $course)" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        const courseSearchInput = document.getElementById('course-search');
        const courseResultsBody = document.getElementById('course-results');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let controller;
        let debounceTimer;

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function buildTableRow(course) {
            const id = escapeHtml(course.id);
            const name = escapeHtml(course.name);
            const duration = escapeHtml(course.duration);
            const fee = Number(course.fee).toFixed(2);
            const difficulty = escapeHtml(course.difficulty);
            const active = course.is_active ? 'Yes' : 'No';

            return `
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-700">${id}</td>
                    <td class="px-4 py-3 text-gray-700">${name}</td>
                    <td class="px-4 py-3 text-gray-700">${duration} weeks</td>
                    <td class="px-4 py-3 text-gray-700">Rs. ${fee}</td>
                    <td class="px-4 py-3 text-gray-700">${difficulty}</td>
                    <td class="px-4 py-3 text-gray-700">${active}</td>
                    <td class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <a href="/courses/${id}" class="text-blue-600 hover:underline">View</a>
                        <a href="/courses/${id}/edit" class="text-blue-600 hover:underline">Edit</a>
                        <form action="/courses/${id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="inline-flex items-center rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        async function searchCourses(search) {
            if (controller) {
                controller.abort();
            }

            controller = new AbortController();

            const params = new URLSearchParams();
            if (search) {
                params.set('search', search);
            }

            try {
                const response = await fetch(`/courses/search?${params.toString()}`, {
                    signal: controller.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const courses = await response.json();

                if (courses.length === 0) {
                    courseResultsBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                        </tr>
                    `;
                    return;
                }

                courseResultsBody.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                courseResultsBody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">Could not load courses. Please try again.</td>
                    </tr>
                `;
            }
        }

        courseSearchInput.addEventListener('input', function (event) {
            clearTimeout(debounceTimer);

            debounceTimer = setTimeout(function () {
                searchCourses(event.target.value.trim());
            }, 300);
        });
    </script>
@endsection
