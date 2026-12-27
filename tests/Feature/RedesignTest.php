<?php

use App\Enums\UserRole;
use App\Models\FinalProject;
use App\Models\MasterClass;
use App\Models\ProjectSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| What the new pages do: continue where you stopped, project answers for the
| coach, editing and ordering lessons, and changing roles.
*/

function finish($student, ...$lessons): void
{
    foreach ($lessons as $lesson) {
        test()->actingAs($student)->post(route('lesson.complete'), ['lesson_id' => $lesson->id]);
    }
}

test('the dashboard continues with the course the student worked on last', function () {
    $student = makeUser();
    $class = makeClass();
    makeCourse($class, lessons: 2);
    $second = makeCourse($class, lessons: 2);
    enroll($student, $class);

    finish($student, $second->lessons[0]);

    $next = $this->actingAs($student)->get(route('dashboard'))->assertOk()->viewData('next');
    expect($next['lesson']->id)->toBe($second->lessons[1]->id);
});

test('the dashboard offers the project after the last lesson, and then nothing', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 1);
    FinalProject::create(['question' => 'q', 'answer' => 'right', 'course_id' => $course->id]);
    enroll($student, $class);
    finish($student, $course->lessons[0]);

    $next = $this->get(route('dashboard'))->viewData('next');
    expect($next['course']->id)->toBe($course->id)->and($next['lesson'])->toBeNull();

    $this->post(route('course.checkProject'), ['answer' => 'right', 'course_id' => $course->id]);
    expect($this->get(route('dashboard'))->assertSee('You are up to date')->viewData('next'))->toBeNull();
});

test('a paid class that is not paid never shows up as the next step', function () {
    $student = makeUser();
    $class = makePaidClass();
    makeCourse($class, lessons: 1);
    enroll($student, $class, paid: false);

    expect($this->actingAs($student)->get(route('dashboard'))->viewData('next'))->toBeNull();
    $this->get(route('userClasses.show'))->assertDontSee($class->name);
});

test('finishing a lesson opens the next one, and the course after the last', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 2);
    enroll($student, $class);
    $this->actingAs($student);

    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[0]->id])
        ->assertRedirect(route('myLesson.show', $course->lessons[1]));
    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[1]->id])
        ->assertRedirect(route('myCourse.show', $course));
});

test('every project answer is saved and only the coach of the class sees them', function () {
    $coach = makeUser('coach');
    $student = makeUser(attributes: ['name' => 'Answering Student']);
    $course = makeCourse($class = makeClass(['coach_id' => $coach->id]), lessons: 1);
    FinalProject::create(['question' => 'q', 'answer' => 'right', 'course_id' => $course->id]);
    enroll($student, $class);
    finish($student, $course->lessons[0]);

    foreach (['first try', 'right'] as $answer) {
        $this->post(route('course.checkProject'), ['answer' => $answer, 'course_id' => $course->id]);
    }

    expect(ProjectSubmission::orderBy('id')->pluck('is_correct', 'answer')->all())->toBe(['first try' => false, 'right' => true]);
    $this->get(route('course.answers', $course))->assertRedirect(route('dashboard'));
    $this->actingAs(makeUser('coach'))->get(route('course.answers', $course))->assertForbidden();
    $this->actingAs($coach)->get(route('course.answers', $course))->assertSee('Answering Student')->assertSee('first try');
});

test('the completion date is the real one and does not move', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 1);
    FinalProject::create(['question' => 'q', 'answer' => 'right', 'course_id' => $course->id]);
    enroll($student, $class);
    finish($student, $course->lessons[0]);

    $this->travelTo('2030-03-04 10:00:00');
    $this->post(route('course.checkProject'), ['answer' => 'right', 'course_id' => $course->id]);
    $this->travelTo('2030-06-07 10:00:00');
    $this->post(route('course.checkProject'), ['answer' => 'right', 'course_id' => $course->id]);

    $this->get(route('user.profile'))->assertSee('Completed on 4 March 2030');
});

test('coaches move lessons, only in their own courses', function () {
    $coach = makeUser('coach');
    $course = makeCourse(makeClass(['coach_id' => $coach->id]), lessons: 3);
    [$one, $two, $three] = $course->lessons;
    $order = fn () => $course->lessons()->pluck('id')->all();

    $this->actingAs($coach)->post(route('lesson.move', $three), ['direction' => 'up']);
    expect($order())->toBe([$one->id, $three->id, $two->id]);

    $this->post(route('lesson.move', $one), ['direction' => 'up']);
    expect($order())->toBe([$one->id, $three->id, $two->id]);

    $this->actingAs(makeUser('coach'))->post(route('lesson.move', $one), ['direction' => 'down'])->assertForbidden();
    expect($order())->toBe([$one->id, $three->id, $two->id]);
});

test('coaches edit only their own courses, projects and lessons, and a new file replaces the old one', function () {
    Storage::fake('local');
    $coach = makeUser('coach');
    $course = makeCourse(makeClass(['coach_id' => $coach->id]));
    FinalProject::create(['question' => 'q', 'answer' => 'a', 'course_id' => $course->id]);
    Storage::disk('local')->put('lessons/old.png', 'old');
    $lesson = makeLesson($course, ['content' => 'old.png']);
    $texts = ['name' => 'Better name', 'description' => 'Better text'];

    $this->actingAs(makeUser('coach'));
    $this->patch(route('course.update', $course), ['name' => 'Hacked'])->assertForbidden();
    $this->patch(route('course.projectUpdate', $course), ['question' => 'x', 'answer' => 'x'])->assertForbidden();
    $this->patch(route('lesson.update', $lesson), $texts)->assertForbidden();

    $this->actingAs($coach);
    $this->patch(route('course.update', $course), ['name' => 'HTML basics'])->assertSessionHasNoErrors();
    $this->patch(route('course.projectUpdate', $course), ['question' => 'new', 'answer' => 'new'])->assertSessionHasNoErrors();
    $this->patch(route('lesson.update', $lesson), $texts)->assertSessionHasNoErrors();

    expect($course->fresh()->name)->toBe('HTML basics')
        ->and($course->project()->value('answer'))->toBe('new')
        ->and($lesson->fresh()->only(['name', 'content']))->toBe(['name' => 'Better name', 'content' => 'old.png']);

    $this->patch(route('lesson.update', $lesson), [...$texts, 'content' => UploadedFile::fake()->image('new.png')]);
    Storage::disk('local')->assertMissing('lessons/old.png');
    Storage::disk('local')->assertExists($lesson->fresh()->filePath());
});

test('videos that browsers cannot play are refused', function (string $name, string $type) {
    Storage::fake('local');
    $course = makeCourse(makeClass(['coach_id' => ($coach = makeUser('coach'))->id]));

    $this->actingAs($coach)->post(route('lesson.store'), [
        'name' => 'Old video', 'description' => 'text', 'course_id' => $course->id,
        'content' => UploadedFile::fake()->create($name, 10, $type),
    ])->assertSessionHasErrors('content');

    expect($course->lessons()->count())->toBe(0);
})->with([['film.avi', 'video/x-msvideo'], ['film.mov', 'video/quicktime']]);

test('coaches find students to add, except the ones already in the class or not approved', function () {
    $class = makeClass(['coach_id' => ($coach = makeUser('coach'))->id]);
    enroll(makeUser(attributes: ['name' => 'Robin Inside']), $class);
    makeUser(attributes: ['name' => 'Robin Outside']);
    makeUser(attributes: ['name' => 'Robin Waiting', 'isApproved' => false]);

    $found = $this->actingAs($coach)->get(route('classe.show', ['class' => $class, 'student' => 'robin']))->viewData('found');

    expect($found->pluck('name')->all())->toBe(['Robin Outside']);
});

test('admins search users and turn a coach without classes back into a student', function () {
    $coach = makeUser('coach', ['name' => 'Kim Teacher']);
    $busy = makeUser('coach');
    makeClass(['coach_id' => $busy->id]);
    $this->actingAs(makeUser('admin'));

    expect($this->get(route('admin.allUsers', ['search' => 'teacher']))->viewData('users')->pluck('id')->all())->toBe([$coach->id]);

    $this->post(route('admin.studentUser', $coach))->assertSessionHas('success');
    $this->post(route('admin.studentUser', $busy))->assertSessionHas('error');

    expect($coach->fresh()->role)->toBe(UserRole::Student)
        ->and($busy->fresh()->role)->toBe(UserRole::Coach);
});

test('calendars only load the dates they show', function () {
    MasterClass::create(['name' => 'May', 'start' => '2030-05-06 10:00', 'end' => '2030-05-06 12:00']);
    MasterClass::create(['name' => 'July', 'start' => '2030-07-06 10:00', 'end' => '2030-07-06 12:00']);
    $long = makeClass(['start' => '2030-04-01 10:00', 'end' => '2030-08-01 10:00']);
    makeClass(['start' => '2030-01-01 10:00', 'end' => '2030-02-01 10:00']);
    $may = ['from' => '2030-04-29', 'to' => '2030-06-03'];
    $this->actingAs(makeUser());

    expect($this->get(route('masterClasses.create', $may))->json('MasterClasses.*.name'))->toBe(['May'])
        ->and($this->get(route('calendar.create', $may))->json('classes.*.id'))->toBe([$long->id]);
});

test('error and empty pages say what to do', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 2);
    enroll($student, $class);
    $this->actingAs($student);

    $this->get('/no-such-page')->assertNotFound()->assertSee('We cannot find this page');
    $this->get(route('myLesson.show', $course->lessons[1]))->assertForbidden()->assertSee('finish the one before it');
    $this->get(route('user.profile'))->assertSee('No completed courses yet');
    $this->actingAs(makeUser('coach'))->get(route('dashboard'))->assertSee('You have no classes yet');
    $this->actingAs(makeUser('admin'))->get(route('dashboard'))->assertSee('Nobody is waiting');
});

test('no private address is written into the waiting page', function () {
    config(['app.contact_email' => null]);
    $this->get(route('waiting'))->assertOk()->assertDontSee('mailto:');

    config(['app.contact_email' => 'help@example.test']);
    $this->get(route('waiting'))->assertSee('mailto:help@example.test');
});
