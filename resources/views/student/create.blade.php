<x-layouts.app title="Create Student">
    <div class="w-full max-w-2xl mx-auto">
        <h1 class="mb-1 text-2xl font-semibold text-gray-900">Create Student</h1>
        <p class="mb-6 text-sm text-gray-500">Add a new student to the register.</p>

        <div class="max-w-2xl rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('students.store') }}" method="POST" novalidate>
                @csrf

                <x-students.form :student="new \App\Models\Student()" />

                <div class="mt-2 flex flex-col-reverse gap-3 sm:flex-row sm:items-center">
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Create Student</button>
                    <a href="{{ route('students.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
