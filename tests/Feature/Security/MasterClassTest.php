<?php

use App\Models\MasterClass;

/*
| Attacks: a student fills the shared calendar with nonsense, or registers with
| a name that contains code, which then runs in the browser of everyone who
| opens the calendar.
*/

function masterClassTimes(): array
{
    return [
        'start' => now()->addDay()->format('Y-m-d').'T10:00',
        'end' => now()->addDay()->format('Y-m-d').'T12:00',
    ];
}

test('students cannot create a master class', function () {
    $this->actingAs(makeUser())->post(route('masterClasses.store'), masterClassTimes())->assertForbidden();

    expect(MasterClass::count())->toBe(0);
});

test('coaches and admins can create a master class', function (string $role) {
    $this->actingAs(makeUser($role))->post(route('masterClasses.store'), masterClassTimes())->assertSessionHasNoErrors();

    expect(MasterClass::sole()->start->format('Y-m-d\TH:i:s'))->toBe(masterClassTimes()['start'].':00');
})->with(['coach', 'admin']);

test('master class dates are checked', function (array $times, string $field) {
    $this->actingAs(makeUser('coach'))
        ->post(route('masterClasses.store'), [...masterClassTimes(), ...$times])
        ->assertSessionHasErrors($field);

    expect(MasterClass::count())->toBe(0);
})->with([
    'not a date' => [['start' => 'junk'], 'start'],
    'in the past' => [['start' => '2020-01-01T10:00'], 'start'],
    'ends before it starts' => [['end' => '2020-01-01T10:00'], 'end'],
]);

test('calendars never put names into the page as HTML', function (string $role, string $route) {
    $page = $this->actingAs(makeUser($role))->get(route($route))->assertOk()->getContent();

    expect($page)->toContain('eventContent')->not->toContain('html: `');
})->with([
    ['coach', 'masterClasses'],
    ['user', 'classesCalendar.show'],
]);
