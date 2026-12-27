<?php

use App\Models\MasterClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** How many queries it takes to open a page. */
function countQueries(User $user, string $url): int
{
    test()->actingAs($user->fresh());
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->get($url)->assertOk();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

test('longer lists do not need more queries', function (string $role, string $route) {
    $user = makeUser($role);
    $add = function () use ($user, $role) {
        $class = makeClass($role === 'coach' ? ['coach_id' => $user->id] : []);
        if ($role === 'user') {
            enroll($user, $class);
        }
    };

    $add();
    $add();
    $few = countQueries($user, route($route));

    foreach (range(1, 6) as $i) {
        $add();
    }

    expect(countQueries($user, route($route)))->toBe($few);
})->with([
    'classes of a student' => ['user', 'userClasses.show'],
    'classes of a coach' => ['coach', 'classes.show'],
    'all users of an admin' => ['admin', 'admin.allUsers'],
]);

test('long lists are split into pages', function () {
    User::factory()->count(25)->create(['isApproved' => false]);
    User::factory()->count(25)->create();
    $this->actingAs(makeUser('admin'));

    foreach (['admin.users', 'admin.allUsers'] as $route) {
        expect($this->get(route($route))->viewData('users'))->toHaveCount(20)
            ->and($this->get(route($route, ['page' => 2]))->viewData('users'))->toHaveCount(5);
    }
});

test('the calendars show the hour that was typed in, without a time zone', function () {
    $class = makeClass(['start' => '2030-05-06 18:30:00', 'end' => '2030-05-07 20:15:00']);
    MasterClass::create(['name' => 'Coach', 'start' => '2030-05-06 10:00:00', 'end' => '2030-05-06 12:00:00']);
    $this->actingAs(makeUser());

    $this->get(route('calendar.create'))
        ->assertJsonPath('classes.0.id', $class->id)
        ->assertJsonPath('classes.0.start', '2030-05-06T18:30:00')
        ->assertJsonPath('classes.0.end', '2030-05-07T20:15:00');
    $this->get(route('masterClasses.create'))
        ->assertJsonPath('MasterClasses.0.start', '2030-05-06T10:00:00')
        ->assertJsonPath('MasterClasses.0.end', '2030-05-06T12:00:00');
});

test('a course has one final project', function () {
    $coach = makeUser('coach');
    $course = makeCourse(makeClass(['coach_id' => $coach->id]));
    $this->actingAs($coach);

    $this->post(route('course.projectStore'), ['question' => 'q', 'answer' => 'first', 'course_id' => $course->id])->assertSessionHasNoErrors();
    $this->post(route('course.projectStore'), ['question' => 'q', 'answer' => 'second', 'course_id' => $course->id])->assertSessionHasErrors('course_id');

    expect($course->project()->pluck('answer')->all())->toBe(['first']);
});
