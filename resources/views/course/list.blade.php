@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <h1>Courses</h1>

    <div class="list-toolbar">
        <div class="form-group">
            <label for="course-search">Search Courses</label>
            <input
                type="search"
                id="course-search"
                placeholder="Search by course name..."
            >
        </div>

        <a href="{{ route('courses.create') }}" class="btn">Create Course</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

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
                <tr>
                    <td>${id}</td>
                    <td>${name}</td>
                    <td>${duration} weeks</td>
                    <td>Rs. ${fee}</td>
                    <td>${difficulty}</td>
                    <td>${active}</td>
                    <td>
                        <a href="/courses/${id}">View</a>
                        <a href="/courses/${id}/edit">Edit</a>
                        <form action="/courses/${id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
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
                            <td colspan="7">No courses found.</td>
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
                        <td colspan="7">Could not load courses. Please try again.</td>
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
