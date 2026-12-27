<?php

use App\Enums\PaymentStatus;
use App\Models\FinalProject;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeStripe;

/*
| A course without a final project is completed with its last lesson, and a
| deleted account gives its seats back.
*/

beforeEach(fn () => $this->stripe = FakeStripe::install());
afterEach(fn () => FakeStripe::uninstall());

function deleteAccount($student)
{
    return test()->actingAs($student)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
}

test('the last lesson completes a course without a project', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 2);
    enroll($student, $class);
    $this->actingAs($student)->travelTo('2030-03-04 10:00:00');

    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[0]->id]);
    $this->get(route('myCourse.show', $course))->assertDontSee('Course completed');

    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[1]->id]);
    $this->get(route('myCourse.show', $course))->assertSee('Course completed');

    // Finishing it again keeps the first date.
    $this->travelTo('2030-06-07 10:00:00');
    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[1]->id]);
    $this->get(route('user.profile'))->assertSee('Completed on 4 March 2030');
});

test('the page celebrates once, right after the course is completed', function () {
    $course = makeCourse($class = makeClass(), lessons: 1);
    enroll($student = makeUser(), $class);
    $this->actingAs($student);
    $page = route('myCourse.show', $course);

    $this->followingRedirects()->post(route('lesson.complete'), ['lesson_id' => $course->lessons[0]->id])
        ->assertSee('data-celebrate', false)->assertSee('data-just', false);
    $this->get($page)->assertDontSee('data-celebrate', false)->assertDontSee('data-just', false);
});

test('the last lesson does not complete a course that has a project', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 1);
    FinalProject::create(['question' => 'q', 'answer' => 'a', 'course_id' => $course->id]);
    enroll($student, $class);

    $this->actingAs($student)->post(route('lesson.complete'), ['lesson_id' => $course->lessons[0]->id]);

    expect($student->courses()->wherePivot('completed', true)->exists())->toBeFalse();
});

test('courses finished before this fix are completed by the migration', function () {
    [$done, $halfway] = [makeUser(), makeUser()];
    $course = makeCourse(makeClass(), lessons: 2);
    $withProject = makeCourse(makeClass(), lessons: 1);
    FinalProject::create(['question' => 'q', 'answer' => 'a', 'course_id' => $withProject->id]);
    makeCourse(makeClass());
    $this->travelTo('2030-03-04 10:00:00');
    $done->lessons()->attach([...$course->lessons->modelKeys(), ...$withProject->lessons->modelKeys()], ['isDone' => true]);
    $halfway->lessons()->attach($course->lessons[0], ['isDone' => true]);

    $migration = require database_path('migrations/2026_12_28_120000_complete_finished_courses_without_a_project.php');
    $migration->up();
    $migration->up();

    $row = DB::table('user_courses')->where('completed', true)->sole();
    expect([$row->user_id, $row->course_id])->toBe([$done->id, $course->id])
        ->and($row->completed_at)->toStartWith('2030-03-04');
});

test('a deleted account gives back the seats of its free and paid classes', function () {
    $student = makeUser();
    $free = makeClass(['seats' => 3]);
    $paid = makePaidClass(['seats' => 3]);
    $other = makeClass(['seats' => 3]);
    $this->actingAs($student)->post(route('classe.join'), ['class_id' => $free->id]);
    $this->post(route('classe.pay', $paid));
    sendWebhook('checkout.session.completed', Payment::sole());
    expect([$free->fresh()->seats, $paid->fresh()->seats])->toBe([2, 2]);

    deleteAccount($student);

    expect([$free->fresh()->seats, $paid->fresh()->seats, $other->fresh()->seats])->toBe([3, 3, 3])
        ->and($student->fresh())->toBeNull()
        ->and(DB::table('user_classes')->count())->toBe(0)
        ->and(Payment::sole()->status)->toBe(PaymentStatus::Paid);
});

test('deleting an account closes a running checkout and gives the seat back once', function () {
    $class = makePaidClass(['seats' => 3]);
    $this->actingAs($student = makeUser())->post(route('classe.pay', $class));

    deleteAccount($student);
    expect(end($this->stripe->requests)['url'])->toEndWith('/expire')
        ->and($class->fresh()->seats)->toBe(3);

    sendWebhook('checkout.session.expired', Payment::sole(), ['payment_status' => 'unpaid'])->assertOk();
    expect($class->fresh()->seats)->toBe(3);
});

test('money that arrives after the account is gone does not keep the seat', function () {
    $class = makePaidClass(['seats' => 3]);
    $this->actingAs($student = makeUser())->post(route('classe.pay', $class));
    $this->stripe->sessionAlreadyPaid = true;

    deleteAccount($student);
    expect($class->fresh()->seats)->toBe(2);

    sendWebhook('checkout.session.completed', Payment::sole())->assertOk();
    sendWebhook('checkout.session.completed', Payment::sole())->assertOk();
    expect($class->fresh()->seats)->toBe(3);
});
