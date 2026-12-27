<?php

use App\Models\Classe;
use App\Models\Course;
use App\Models\FinalProject;
use App\Models\Lesson;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Attack: a coach changes the number in the URL, or a hidden form field, and
| reads or edits the classes of another coach.
*/

beforeEach(function () {
    $this->owner = makeUser('coach');
    $this->other = makeUser('coach');
    $this->class = makeClass(['coach_id' => $this->owner->id, 'name' => 'Owned by someone else']);
    $this->course = makeCourse($this->class, lessons: 1);
});

test('coaches cannot open the class, course or lesson of another coach', function () {
    $this->actingAs($this->other);

    $this->get(route('classe.show', $this->class))->assertForbidden();
    $this->get(route('course.show', $this->course))->assertForbidden();
    $this->get(route('lesson.show', $this->course->lessons->first()))->assertForbidden();
});

test('coaches only see their own classes in the list', function () {
    makeClass(['coach_id' => $this->other->id, 'name' => 'My own class']);

    $this->actingAs($this->other)
        ->get(route('classes.show'))
        ->assertSee('My own class')
        ->assertDontSee('Owned by someone else');
});

test('coaches cannot add anything to the class of another coach', function () {
    Storage::fake('local');
    $this->actingAs($this->other);

    $this->post(route('course.store'), ['name' => 'Hacked', 'classe_id' => $this->class->id])->assertForbidden();
    $this->post(route('course.projectStore'), ['question' => 'q', 'answer' => 'a', 'course_id' => $this->course->id])->assertForbidden();
    $this->post(route('lesson.store'), [
        'name' => 'Hacked',
        'description' => 'd',
        'course_id' => $this->course->id,
        'content' => UploadedFile::fake()->image('x.png'),
    ])->assertForbidden();
    $this->post(route('class.assign'), ['user_id' => makeUser()->id, 'class_id' => $this->class->id])->assertForbidden();

    expect(Course::count())->toBe(1)
        ->and(Lesson::count())->toBe(1)
        ->and(FinalProject::count())->toBe(0)
        ->and($this->class->users()->count())->toBe(0);
});

test('a new class always belongs to the coach who creates it', function () {
    $this->actingAs($this->other)->post(route('class.store'), [
        'name' => 'New class',
        'seats' => 5,
        'premium' => 0,
        'coach_id' => $this->owner->id,
        'startTime' => now()->addDay()->format('Y-m-d\TH:i'),
        'endTime' => now()->addDays(2)->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();

    expect(Classe::where('name', 'New class')->sole()->coach_id)->toBe($this->other->id);
});

test('a class needs at least one seat and keeps its start and end time', function () {
    $data = [
        'name' => 'Evening class',
        'seats' => -5,
        'premium' => 0,
        'startTime' => now()->addDay()->format('Y-m-d').'T18:30',
        'endTime' => now()->addDays(2)->format('Y-m-d').'T20:15',
    ];
    $this->actingAs($this->other);

    $this->post(route('class.store'), $data)->assertSessionHasErrors('seats');

    $this->post(route('class.store'), [...$data, 'seats' => 5])->assertSessionHasNoErrors();
    $class = Classe::where('name', 'Evening class')->sole();
    expect((string) $class->start)->toContain('18:30')
        ->and((string) $class->end)->toContain('20:15');
});
