<x-layouts.app title="Home">
    <div class="py-8 sm:py-12">
        <h1 class="mb-1 text-2xl font-semibold text-gray-900">Training Institute</h1>

        <p class="mb-6 max-w-2xl text-sm text-gray-500">
            This application keeps the institute's student register and its course catalogue.
            Use the links below to view either register.
        </p>

        <div class="flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('students.index') }}"
               class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Students</a>
            <a href="{{ route('courses.index') }}"
               class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Courses</a>
        </div>
    </div>
</x-layouts.app>
