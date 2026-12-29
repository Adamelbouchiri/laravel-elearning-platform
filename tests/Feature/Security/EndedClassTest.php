<?php

use App\Models\Payment;
use Tests\Support\FakeStripe;

/*
| Problem: a student joins, or even pays for, a class that is already over.
*/

beforeEach(function () {
    $this->stripe = FakeStripe::install();
    $this->past = ['start' => now()->subMonth(), 'end' => now()->subMinute()];
});

afterEach(fn () => FakeStripe::uninstall());

test('an ended free class cannot be joined', function () {
    $class = makeClass($this->past);

    $this->actingAs(makeUser())
        ->post(route('classe.join'), ['class_id' => $class->id])
        ->assertSessionHas('error', 'This class has ended. Nobody can join it anymore.');

    expect($class->users()->count())->toBe(0)
        ->and($class->fresh()->seats)->toBe(5);
});

test('an ended paid class cannot be paid for', function () {
    $class = makePaidClass($this->past);

    $this->actingAs(makeUser())
        ->post(route('classe.pay', $class))
        ->assertSessionHas('error', 'This class has ended. Nobody can join it anymore.');

    expect($this->stripe->created())->toBe([])
        ->and(Payment::count())->toBe(0)
        ->and($class->fresh()->seats)->toBe(5);
});

test('a class that started but has not ended can still be joined', function () {
    $class = makeClass(['start' => now()->subWeek(), 'end' => now()->addMinute()]);

    $this->actingAs(makeUser())->post(route('classe.join'), ['class_id' => $class->id])->assertSessionHas('success');

    expect($class->users()->count())->toBe(1);
});

test('coaches cannot add students to an ended class', function () {
    $coach = makeUser('coach');
    $open = makeClass(['coach_id' => $coach->id]);
    $ended = makeClass(['coach_id' => $coach->id, ...$this->past]);
    $this->actingAs($coach);

    $this->get(route('classe.show', $open))->assertSee('Add a student');
    $this->get(route('classe.show', $ended))->assertDontSee('Add a student');
    $this->post(route('class.assign'), ['user_id' => makeUser()->id, 'class_id' => $ended->id])->assertSessionHas('error');

    expect($ended->users()->count())->toBe(0);
});

test('the calendar offers ended classes to nobody, but keeps them for their students', function () {
    $ended = makeClass($this->past);
    $open = makeClass();
    enroll($member = makeUser(), $ended);

    expect($this->actingAs(makeUser())->get(route('calendar.create'))->json('classes.*.id'))->toBe([$open->id])
        ->and($this->actingAs($member)->get(route('calendar.create'))->json('classes.*.id'))->toBe([$ended->id, $open->id]);
});
