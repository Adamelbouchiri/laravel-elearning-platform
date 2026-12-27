<x-app-layout :title="'Answers in '.$course->name">
    <x-back :href="route('course.show', $course)">{{ $course->name }}</x-back>
    <section class="sheet">
        <h1>Project answers</h1>
        @if (! $course->project)
            <x-empty title="This course has no final project" class="mt-6">Add a question to the course first.</x-empty>
        @else
            <p class="mt-4">{{ Str::finish($course->project->question, '?') }} <span class="muted">Right answer: {{ $course->project->answer }}</span></p>
            @if ($submissions->isEmpty())
                <x-empty title="No answers yet" class="mt-6">Answers appear here when students finish the last lesson and try the project.</x-empty>
            @else
                <x-table label="Answers of students" :columns="['Student', 'Answer', 'Result', 'Date']" class="mt-8">
                    @foreach ($submissions as $submission)
                        <tr>
                            <td>{{ $submission->user->name }}</td>
                            <td class="break-words">{{ $submission->answer }}</td>
                            <td><x-badge :tone="$submission->is_correct ? 'done' : 'wrong'">{{ $submission->is_correct ? 'Right' : 'Wrong' }}</x-badge></td>
                            <td class="whitespace-nowrap">{{ $submission->created_at->format('j M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </x-table>
                {{ $submissions->links() }}
            @endif
        @endif
    </section>
</x-app-layout>
