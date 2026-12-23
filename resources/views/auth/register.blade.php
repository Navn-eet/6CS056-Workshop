<x-layouts.app title="Register">
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="w-full max-w-md">
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                <h1 class="mb-1 text-2xl font-semibold text-gray-900">Register</h1>
                <p class="mb-6 text-sm text-gray-500">Create an account to manage the student register and course catalogue.</p>

                <form action="{{ route('register') }}" method="POST" novalidate>
                    @csrf

                    <x-form-input name="name" label="Name" autocomplete="name" />
                    <x-form-input name="email" label="Email" type="email" autocomplete="email" />
                    <x-form-input name="password" label="Password" type="password" autocomplete="new-password" />
                    <x-form-input name="password_confirmation" label="Confirm Password" type="password" autocomplete="new-password" />

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Register</button>
                        <a href="{{ route('login') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800">Already registered? Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
