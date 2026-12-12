<x-layouts.app title="Courses">
    <h1>Courses</h1>
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group" style="margin-top: 16px;">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            style="width: 100%; max-width: 400px; padding: 6px;"
        >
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
                @if(auth()->user()->role === 'admin')
                    <th>Owner</th>
                @endif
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
                    @if(auth()->user()->role === 'admin')
                        <td>{{ $course->user->name }} (ID {{ $course->user_id }})</td>
                    @endif
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const isAdmin = @json(auth()->user()->role === 'admin');
        const columnCount = isAdmin ? 8 : 7;

        let searchTimeout;
        let courseController = null;

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function formatFee(fee) {
            return Number(fee).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        async function searchCourses(search) {
            const params = new URLSearchParams({ search: search.trim() });

            if (courseController) {
                courseController.abort();
            }
            courseController = new AbortController();

            try {
                const response = await fetch(`/courses/search?${params}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: courseController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }

                const data = await response.json();

                if (data.courses.length === 0) {
                    courseResults.innerHTML = `<tr><td colspan="${columnCount}">No courses found.</td></tr>`;
                    return;
                }

                courseResults.innerHTML = data.courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                courseResults.innerHTML = `<tr><td colspan="${columnCount}">Could not load courses. Please try again.</td></tr>`;
            }
        }

        searchInput.addEventListener('input', function () {
            const value = this.value;

            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(function () {
                searchCourses(value);
            }, 300);
        });

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const ownerCell = isAdmin
                ? `<td>${escapeHtml(course.owner)} (ID ${course.user_id})</td>`
                : '';

            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${escapeHtml(course.name)}</td>
                    <td>${course.duration} weeks</td>
                    <td>${formatFee(course.fee)}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    ${ownerCell}
                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>
                        <form action="/courses/${course.id}" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>
</x-layouts.app>
