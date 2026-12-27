<?php

use Illuminate\Support\Facades\DB;

/*
| Attacks: send someone else's user_id to enrol them, send the id of a paid
| class to the free form, or have two people take the last seat together.
*/

test('students can join a free class', function () {
    $student = makeUser();
    $class = makeClass(['seats' => 5]);

    $this->actingAs($student)->post(route('classe.join'), ['class_id' => $class->id]);

    expect($class->users()->sole()->id)->toBe($student->id)
        ->and($class->fresh()->seats)->toBe(4);
});

test('students can only enrol themselves', function () {
    $student = makeUser();
    $victim = makeUser();
    $class = makeClass();

    $this->actingAs($student)->post(route('classe.join'), ['user_id' => $victim->id, 'class_id' => $class->id]);

    expect($class->users()->pluck('users.id')->all())->toBe([$student->id]);
});

test('paid classes cannot be joined through the free form', function () {
    $class = makePaidClass();
    $student = makeUser();

    $this->actingAs($student)
        ->post(route('classe.join'), ['user_id' => $student->id, 'class_id' => $class->id])
        ->assertSessionHas('error');

    expect($class->users()->count())->toBe(0)
        ->and($class->fresh()->seats)->toBe(5);
});

test('joining twice takes one seat', function () {
    $student = makeUser();
    $class = makeClass();
    $this->actingAs($student);

    $this->post(route('classe.join'), ['user_id' => $student->id, 'class_id' => $class->id]);
    $this->post(route('classe.join'), ['user_id' => $student->id, 'class_id' => $class->id])->assertSessionHas('error');

    expect($class->users()->count())->toBe(1)
        ->and($class->fresh()->seats)->toBe(4);
});

test('the last seat cannot be sold twice', function () {
    $student = makeUser();
    $class = makeClass(['seats' => 1]);

    // Someone else takes the last seat right after our request looked at the class.
    $raced = false;
    DB::listen(function ($query) use (&$raced, $class) {
        if (! $raced && preg_match('/^select \* from "classes"/', $query->sql)) {
            $raced = true;
            DB::table('classes')->where('id', $class->id)->update(['seats' => 0]);
        }
    });

    $this->actingAs($student)->post(route('classe.join'), ['user_id' => $student->id, 'class_id' => $class->id]);

    expect($raced)->toBeTrue()
        ->and(session('error'))->toContain('No seats')
        ->and($class->users()->count())->toBe(0);
});

test('joining a class that does not exist is an error, not a crash', function () {
    $student = makeUser();

    $this->actingAs($student)
        ->post(route('classe.join'), ['user_id' => $student->id, 'class_id' => 999])
        ->assertSessionHasErrors('class_id');
});

test('coaches can enrol approved students in their free classes only', function () {
    $coach = makeUser('coach');
    $free = makeClass(['coach_id' => $coach->id]);
    $paid = makePaidClass(['coach_id' => $coach->id]);
    $student = makeUser();
    $waiting = makeUser('user', ['isApproved' => false]);
    $this->actingAs($coach);

    $this->post(route('class.assign'), ['user_id' => $student->id, 'class_id' => $free->id])->assertSessionHas('success');
    $this->post(route('class.assign'), ['user_id' => $waiting->id, 'class_id' => $free->id]);
    $this->post(route('class.assign'), ['user_id' => $student->id, 'class_id' => $paid->id])->assertSessionHas('error');

    expect($free->users()->pluck('users.id')->all())->toBe([$student->id])
        ->and($paid->users()->count())->toBe(0);
});
