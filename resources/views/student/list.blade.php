<x-layouts.app title="Students">
    <h1 class="mb-1 text-2xl font-semibold text-gray-900">Students</h1>
    <p class="mb-6 text-sm text-gray-500">Browse, search and manage the institute's student register.</p>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full sm:max-w-xs">
            <label for="student-search" class="mb-1 block text-sm font-medium text-gray-700">Search Students</label>
            <input type="search" id="student-search" placeholder="Search students..."
                   class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <a href="{{ route('students.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Create Student</a>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">ID</th>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Phone</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody id="student-table-body">
                    {{-- Students will be loaded using the Fetch API. --}}
                </tbody>
            </table>
        </div>
    </div>

    <div id="student-pagination" class="mt-4 flex items-center justify-between gap-2">
        <button type="button" id="student-previous" disabled
                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">Previous</button>
        <span id="student-page" class="text-sm text-gray-600">Page 1</span>
        <button type="button" id="student-next"
                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">Next</button>
    </div>

    <script>
        const csrfToken = @json(csrf_token());

        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderStudents(data) {
            if (!data.length) {
                return '<tr><td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">No students found.</td></tr>';
            }

            return data.map((student) => `
                <tr class="border-t border-gray-200 hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-500">${escapeHtml(student.id)}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">${escapeHtml(student.name)}</td>
                    <td class="px-4 py-3 text-gray-600">${escapeHtml(student.email)}</td>
                    <td class="px-4 py-3 text-gray-600">${escapeHtml(student.phone ?? '')}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <a href="/students/${encodeURIComponent(student.id)}" class="text-sm font-medium text-blue-600 hover:text-blue-800">View</a>
                            <a href="/students/${encodeURIComponent(student.id)}/edit" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>
                            <form action="/students/${encodeURIComponent(student.id)}" method="POST" class="inline"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800 cursor-pointer">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function updateStudentPagination(current, last) {
            const previousButton = document.getElementById('student-previous');
            const nextButton = document.getElementById('student-next');
            const pageLabel = document.getElementById('student-page');

            previousButton.disabled = current <= 1;
            nextButton.disabled = current >= last;
            pageLabel.textContent = `Page ${current}`;
        }

        async function loadStudents(page = 1) {
            const search = document.getElementById('student-search').value;
            const params = new URLSearchParams({ page: String(page), search });

            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            try {
                const response = await fetch(`/students/data?${params.toString()}`, {
                    signal: studentController.signal,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const data = await response.json();

                document.getElementById('student-table-body').innerHTML = renderStudents(data.students);
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                document.getElementById('student-table-body').innerHTML =
                    '<tr><td colspan="5">Unable to load students. Please try again.</td></tr>';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadStudents(1);

            document.getElementById('student-next').addEventListener('click', () => {
                if (currentStudentPage < lastStudentPage) {
                    loadStudents(currentStudentPage + 1);
                }
            });

            document.getElementById('student-previous').addEventListener('click', () => {
                if (currentStudentPage > 1) {
                    loadStudents(currentStudentPage - 1);
                }
            });

            let searchTimer = null;
            document.getElementById('student-search').addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    loadStudents(1);
                }, 300);
            });
        });
    </script>
</x-layouts.app>
