<?php

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;

/*
| The menu at the side, the start page for everyone, the overview of the admin,
| the certificate and the desk that fills with completed courses.
*/

function pay(User $student, $class, array $attributes = []): Payment
{
    return Payment::factory()->paid()->for($student)->for($class)->create($attributes);
}

test('every role has the sidebar with its own pages', function (string $role, string $own, string $other) {
    $this->actingAs(makeUser($role))->get(route('dashboard'))
        ->assertOk()
        ->assertSee('class="sidebar', false)
        ->assertSee('href="'.route($own).'"', false)
        ->assertDontSee('href="'.route($other).'"', false);
})->with([
    'admin' => ['admin', 'admin.allUsers', 'coach.show'],
    'coach' => ['coach', 'coach.show', 'admin.allUsers'],
    'student' => ['user', 'userClasses.show', 'admin.allUsers'],
]);

test('the start page is open to everyone, also when signed in', function (?string $role, bool $approved) {
    if ($role) {
        $this->actingAs(makeUser($role, ['isApproved' => $approved]));
    }

    $this->get('/')->assertOk()->assertSee('Try a small lesson now')->assertDontSee('class="sidebar', false);
})->with([
    'guest' => [null, false],
    'waiting' => ['user', false],
    'student' => ['user', true],
    'coach' => ['coach', true],
    'admin' => ['admin', true],
]);

test('the overview counts real people, classes and confirmed payments', function () {
    $this->travelTo('2030-05-08 12:00:00'); // a Wednesday
    $admin = makeUser('admin', ['created_at' => now()->subYear()]);
    $coach = makeUser('coach', ['created_at' => now()->subYear()]);
    $student = makeUser(attributes: ['created_at' => now()->subWeeks(2)]);
    makeUser(attributes: ['isApproved' => false]);

    $class = makePaidClass(['coach_id' => $coach->id]);
    makeClass(['coach_id' => $coach->id, 'start' => now()->subMonth(), 'end' => now()->subDay()]);
    pay($student, $class, ['amount' => 4500, 'currency' => 'usd']);
    pay($student, $class, ['amount' => 2000, 'currency' => 'eur']);
    pay($student, $class, ['amount' => 9900, 'currency' => 'usd', 'status' => PaymentStatus::Pending, 'paid_at' => null]);

    $page = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('1 person is waiting for you');

    expect($page->viewData('studentCount'))->toBe(1)
        ->and($page->viewData('coachCount'))->toBe(1)
        ->and($page->viewData('classCount'))->toBe(1)
        ->and($page->viewData('income')->all())->toBe(['€20.00', '$45.00'])
        ->and($page->viewData('payments'))->toHaveCount(2)
        ->and($page->viewData('weeks')->pluck('count')->all())->toBe([0, 0, 0, 0, 0, 1, 0, 1]);
});

test('the overview does not need more queries when there is more to show', function () {
    $admin = makeUser('admin');
    $count = function () use ($admin) {
        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        return $queries;
    };
    $add = fn () => pay(makeUser(), makePaidClass());

    $add();
    $few = $count();
    $add();
    $add();

    expect($count())->toBe($few);
});

test('only a student who completed the course gets the certificate', function () {
    $this->travelTo('2030-03-04 10:00:00');
    $course = makeCourse($class = makeClass(), lessons: 1);
    $student = makeUser(attributes: ['name' => 'Robin Vale']);
    $other = makeUser(attributes: ['name' => 'Kim Other']);
    enroll($student, $class);
    enroll($other, $class);

    $this->actingAs($student)->get(route('certificate', $course))->assertForbidden()->assertSee('when you complete this course');

    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[0]->id]);
    $this->get(route('certificate', $course))->assertOk()
        ->assertSeeInOrder(['Robin Vale', 'HTML', 'Web Basics', $class->coach->name, 'Completed on 4 March 2030']);
    $this->get(route('myCourse.show', $course))->assertSee(route('certificate', $course));

    $this->actingAs($other)->get(route('certificate', $course))->assertForbidden();
});

test('every completed course puts a book on the desk', function () {
    $student = makeUser();
    $course = makeCourse($class = makeClass(), lessons: 1);
    enroll($student, $class);

    $this->actingAs($student)->get(route('dashboard'))->assertSee('puts a book on your desk');

    $this->post(route('lesson.complete'), ['lesson_id' => $course->lessons[0]->id]);
    expect($this->get(route('dashboard'))->assertSee('1 completed course')->viewData('completedIds'))->toBe([$course->id]);
});
