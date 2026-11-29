<x-layouts.app title="Register">
    <h1>Register</h1>

    <form action="{{ route('register') }}" method="POST" novalidate>
        @csrf

        <x-form-input name="name" label="Name" autocomplete="name" />
        <x-form-input name="email" label="Email" type="email" autocomplete="email" />
        <x-form-input name="password" label="Password" type="password" autocomplete="new-password" />
        <x-form-input name="password_confirmation" label="Confirm Password" type="password" autocomplete="new-password" />

        <button type="submit" class="btn">Register</button>
        <a href="{{ route('login') }}">Already registered? Login</a>
    </form>
</x-layouts.app>
