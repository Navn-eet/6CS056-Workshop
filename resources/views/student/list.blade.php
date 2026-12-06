<x-layouts.app title="Students">
    <h1>Students</h1>

    <div class="list-toolbar">
        <div class="form-group">
            <label for="student-search">Search Students</label>
            <input type="search" id="student-search" placeholder="Search students...">
        </div>

        <a href="{{ route('students.create') }}" class="btn">Create Student</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using the Fetch API. --}}
        </tbody>
    </table>

    <div id="student-pagination">
        <button type="button" id="student-previous" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next">Next</button>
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
                return '<tr><td colspan="5">No students found.</td></tr>';
            }

            return data.map((student) => `
                <tr>
                    <td>${escapeHtml(student.id)}</td>
                    <td>${escapeHtml(student.name)}</td>
                    <td>${escapeHtml(student.email)}</td>
                    <td>${escapeHtml(student.phone ?? '')}</td>
                    <td>
                        <a href="/students/${encodeURIComponent(student.id)}">View</a>
                        <a href="/students/${encodeURIComponent(student.id)}/edit">Edit</a>
                        <form action="/students/${encodeURIComponent(student.id)}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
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
