<?php

use App\Models\FinalProject;
use App\Models\Lesson;
use Illuminate\Support\Facades\DB;

/*
| Attack: a student changes the number in the URL and reads lessons of a class
| they never joined, never paid for, or have not reached yet.
*/

beforeEach(function () {
    $this->student = makeUser();
    $this->class = makeClass();
    $this->course = makeCourse($this->class, lessons: 3);
    [$this->first, $this->second, $this->third] = $this->course->lessons;
});

function complete(Lesson $lesson)
{
    return test()->post(route('lesson.complete'), ['lesson_id' => $lesson->id]);
}

function courseCompleted(): bool
{
    return DB::table('user_courses')->where('user_id', test()->student->id)->where('completed', true)->exists();
}

test('students who did not join cannot open the class, course or lesson', function () {
    $this->actingAs($this->student);

    $this->get(route('myClass.show', $this->class))->assertForbidden();
    $this->get(route('myCourse.show', $this->course))->assertForbidden();
    $this->get(route('myLesson.show', $this->first))->assertForbidden();
    complete($this->first)->assertForbidden();
});

test('students who joined a paid class without paying cannot open it', function () {
    $class = makePaidClass();
    $course = makeCourse($class, lessons: 1);
    enroll($this->student, $class, paid: false);
    $this->actingAs($this->student);

    $this->get(route('myClass.show', $class))->assertForbidden();
    $this->get(route('myCourse.show', $course))->assertForbidden();
    $this->get(route('myLesson.show', $course->lessons->first()))->assertForbidden();
});

test('students who paid can open it', function () {
    $class = makePaidClass();
    $course = makeCourse($class, lessons: 1);
    enroll($this->student, $class, paid: true);
    $this->actingAs($this->student);

    $this->get(route('myClass.show', $class))->assertOk();
    $this->get(route('myCourse.show', $course))->assertOk();
    $this->get(route('myLesson.show', $course->lessons->first()))->assertOk();
});

test('a lesson opens only after the previous one is finished', function () {
    enroll($this->student, $this->class);
    $this->actingAs($this->student);

    $this->get(route('myLesson.show', $this->first))->assertOk();
    $this->get(route('myLesson.show', $this->second))->assertForbidden();
    complete($this->second)->assertForbidden();

    complete($this->first);
    $this->get(route('myLesson.show', $this->second))->assertOk();
    $this->get(route('myLesson.show', $this->third))->assertForbidden();
});

test('the next lesson is found even when lessons were not created in a row', function () {
    // A lesson of another course takes the number in between.
    makeCourse($this->class, lessons: 1);
    $fourth = makeLesson($this->course, ['name' => 'Lesson 4']);
    enroll($this->student, $this->class);
    $this->actingAs($this->student);

    foreach ([$this->first, $this->second, $this->third] as $lesson) {
        complete($lesson);
    }

    $this->get(route('myLesson.show', $fourth))->assertOk();
    $this->get(route('myCourse.show', $this->course))->assertSee(route('myLesson.show', $fourth));
});

test('lessons follow their position, not the order they were created in', function () {
    $this->first->update(['position' => 9]);
    enroll($this->student, $this->class);
    $this->actingAs($this->student);

    $this->get(route('myLesson.show', $this->second))->assertOk();
    $this->get(route('myLesson.show', $this->first))->assertForbidden();
});

test('a lesson added after a student joined is part of the course', function () {
    enroll($this->student, $this->class);
    makeLesson($this->course, ['name' => 'Added later']);

    $this->actingAs($this->student)
        ->get(route('myCourse.show', $this->course))
        ->assertOk()
        ->assertSee('Added later');
});

test('a course without lessons shows an empty state', function () {
    enroll($this->student, $this->class);
    $empty = makeCourse($this->class);

    $this->actingAs($this->student)->get(route('myCourse.show', $empty))->assertOk();
});

test('a finished course without a project still opens', function () {
    enroll($this->student, $this->class);
    $this->actingAs($this->student);
    foreach ($this->course->lessons as $lesson) {
        complete($lesson);
    }

    $this->get(route('myCourse.show', $this->course))->assertOk();
});

test('the project only counts after all lessons and with the answer of this course', function () {
    enroll($this->student, $this->class);
    $project = FinalProject::create(['question' => 'q', 'answer' => 'right', 'course_id' => $this->course->id]);
    $otherCourse = makeCourse(makeClass(), lessons: 1);
    $otherProject = FinalProject::create(['question' => 'q', 'answer' => 'known', 'course_id' => $otherCourse->id]);
    $this->actingAs($this->student);
    $answer = fn (string $text, FinalProject $for) => $this->post(route('course.checkProject'), [
        'answer' => $text,
        'course_id' => $this->course->id,
        'project_id' => $for->id,
    ]);

    // Right answer, but the lessons were skipped.
    $answer('right', $project)->assertForbidden();
    expect(courseCompleted())->toBeFalse();

    foreach ($this->course->lessons as $lesson) {
        complete($lesson);
    }

    // The known answer of a different course.
    $answer('known', $otherProject);
    expect(courseCompleted())->toBeFalse();

    $answer('right', $project);
    expect(courseCompleted())->toBeTrue();
});

test('the project of a class the student did not join is refused', function () {
    FinalProject::create(['question' => 'q', 'answer' => 'right', 'course_id' => $this->course->id]);

    $this->actingAs($this->student)
        ->post(route('course.checkProject'), ['answer' => 'right', 'course_id' => $this->course->id, 'project_id' => 1])
        ->assertForbidden();
});
