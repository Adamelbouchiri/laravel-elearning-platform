<x-app-layout :title="$class->name">
    <x-back :href="route('classes.show')">My classes</x-back>
    <section class="sheet">
        <x-cover :number="$class->id" :title="$class->name">
        <p class="mt-4">{{ $class->start->format('j F Y, H:i') }} to {{ $class->end->format('j F Y, H:i') }}</p>
        <p class="muted">{{ $class->priceLabel() }}, {{ $students->total() }} {{ Str::plural('student', $students->total()) }}, {{ $class->seats }} {{ Str::plural('seat', $class->seats) }} left</p>
        </x-cover>

        <div class="grid gap-x-16 gap-y-12 grid-cols-[minmax(0,1fr)] @4xl:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
            <section>
                <h2 class="mb-4">Courses</h2>
                @if ($class->courses->isEmpty())
                    <x-empty title="No courses yet">A course is a group of lessons that students follow in order. Add the first one below.</x-empty>
                @else
                    <ul class="mb-6">
                        @foreach ($class->courses as $course)
                            <x-book kind="course" :number="$course->id" :title="$course->name" :href="route('course.show', $course)">
                                <p>{{ $course->lessons->count() }} {{ Str::plural('lesson', $course->lessons->count()) }}</p>
                            </x-book>
                        @endforeach
                    </ul>
                @endif
                <form method="POST" action="{{ route('course.store') }}" class="border-t border-crease pt-6">
                    @csrf
                    <input type="hidden" name="classe_id" value="{{ $class->id }}">
                    <x-field label="Name of a new course" name="name" :value="old('name')" required maxlength="255" />
                    <x-button variant="quiet" class="mt-4" data-busy="Adding…">Add course</x-button>
                </form>
            </section>

            <section>
                <h2 class="mb-4">Students</h2>
                @if ($students->isEmpty())
                    <x-empty title="No students yet">{{ $class->hasEnded() ? 'This class has ended, so nobody can join it anymore.' : ($class->isPremium ? 'Students join a paid class by paying for it.' : 'Students can join from the calendar, or you can add them below.') }}</x-empty>
                @else
                    <x-table label="Students in this class" :columns="['Name', 'Lessons finished']">
                        @foreach ($students as $student)
                            <tr>
                                <td class="[overflow-wrap:anywhere]">{{ $student->name }}<span class="muted block">{{ $student->email }}</span></td>
                                <td>{{ $student->finished_count }} of {{ $lessonCount }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                    {{ $students->links() }}
                @endif

                {{-- Students of a paid class have to pay, so nobody is added by hand. Nobody joins an ended class. --}}
                @unless ($class->isPremium || $class->hasEnded())
                    <div id="add" class="mt-8 scroll-mt-8 border-t border-crease pt-6">
                        <form method="GET" action="{{ route('classe.show', $class) }}#add" role="search">
                            <x-field label="Add a student" name="student" type="search" :value="$search" required hint="Search by name or email" />
                            <x-button variant="quiet" class="mt-4" data-busy="Searching…">Search</x-button>
                        </form>
                        @if ($search !== '')
                            @if ($found->isEmpty())
                                <p class="mt-6" role="status">No student found for “{{ $search }}” who is not in the class already.</p>
                            @else
                                <ul class="rows mt-6">
                                    @foreach ($found as $student)
                                        <li class="flex flex-wrap items-center justify-between gap-3">
                                            <span class="min-w-0 break-words">{{ $student->name }}<span class="muted block">{{ $student->email }}</span></span>
                                            <form method="POST" action="{{ route('class.assign') }}">
                                                @csrf
                                                <input type="hidden" name="class_id" value="{{ $class->id }}">
                                                <input type="hidden" name="user_id" value="{{ $student->id }}">
                                                <x-button data-busy="Adding…" aria-label="Add {{ $student->name }}">Add</x-button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </div>
                @endunless
            </section>
        </div>
    </section>
</x-app-layout>
