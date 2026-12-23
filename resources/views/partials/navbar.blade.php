<nav class="navbar">
    <a href="{{ url('/') }}" class="brand">Training Institute</a>

    <div class="flex flex-col gap-2 md:flex-row md:items-center md:gap-6">
        @auth
            <a href="{{ route('students.index') }}"
               class="{{ request()->routeIs('students.*') ? 'active' : 'text-gray-300 hover:text-white hover:bg-gray-700 rounded px-3 py-2' }}">
                Students
            </a>
            <a href="{{ route('courses.index') }}"
               class="{{ request()->routeIs('courses.*') ? 'active' : 'text-gray-300 hover:text-white hover:bg-gray-700 rounded px-3 py-2' }}">
                Courses
            </a>
            <form action="{{ route('logout') }}" method="POST" class="md:inline">
                @csrf
                <button type="submit" class="w-full text-left text-gray-300 hover:text-white hover:bg-gray-700 rounded px-3 py-2 cursor-pointer md:w-auto">Log Out</button>
            </form>
        @else
            <a href="{{ route('login') }}"
               class="{{ request()->routeIs('login') ? 'active' : 'text-gray-300 hover:text-white hover:bg-gray-700 rounded px-3 py-2' }}">
                Login
            </a>
            <a href="{{ route('register') }}"
               class="{{ request()->routeIs('register') ? 'active' : 'text-gray-300 hover:text-white hover:bg-gray-700 rounded px-3 py-2' }}">
                Register
            </a>
        @endauth
    </div>
</nav>
