<x-layouts.app title="Student Details">
    <h1 class="mb-1 text-2xl font-semibold text-gray-900">Student Details</h1>
    <p class="mb-6 text-sm text-gray-500">Full record for {{ $student->name }}.</p>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2 [&_strong]:font-medium [&_strong]:text-gray-500">
            <p class="text-gray-900"><strong>ID:</strong> {{ $student->id }}</p>
            <p class="text-gray-900"><strong>Name:</strong> {{ $student->name }}</p>
            <p class="text-gray-900"><strong>Email:</strong> {{ $student->email }}</p>
            <p class="text-gray-900"><strong>Phone:</strong> {{ $student->phone }}</p>
            <p class="text-gray-900"><strong>Address:</strong> {{ $student->address }}</p>
            <p class="text-gray-900"><strong>Date of Birth:</strong> {{ $student->date_of_birth?->format('d M Y') }}</p>
            <p class="text-gray-900"><strong>Age:</strong> {{ $student->age ?? 'Not available' }}</p>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <a href="{{ route('students.edit', $student) }}"
           class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Edit Student</a>
        <a href="{{ route('students.index') }}"
           class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to Students</a>
    </div>
</x-layouts.app>
