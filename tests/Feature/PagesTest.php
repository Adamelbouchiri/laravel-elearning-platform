<?php

use App\Models\Classe;
use App\Models\Course;
use App\Models\FinalProject;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;

/*
| Every page should open for the role that uses it. These tests catch a page
| broken by an upgrade or a redesign; permissions are tested separately.
*/

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => 'coach', 'isApproved' => true]);
    $this->student = User::factory()->create(['role' => 'user', 'isApproved' => true]);
    $this->admin = User::factory()->create(['role' => 'admin', 'isApproved' => true]);

    $this->class = Classe::create([
        'name' => 'Web Basics',
        'seats' => 5,
        'coach_id' => $this->coach->id,
        'isPremium' => false,
        'start' => now()->addDay(),
        'end' => now()->addMonth(),
    ]);
    $this->course = Course::create(['name' => 'HTML', 'classe_id' => $this->class->id]);
    $this->lesson = Lesson::create([
        'name' => 'First page',
        'description' => 'Write a first page',
        'course_id' => $this->course->id,
        'content' => 'first-page.png',
    ]);
    FinalProject::create(['question' => 'Which tag makes a link', 'answer' => 'a', 'course_id' => $this->course->id]);

    $this->student->classes()->attach($this->class);
    $this->student->courses()->attach($this->course);
    $this->student->lessons()->attach($this->lesson);
});

test('guests can open the public pages', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/', '/login', '/register', '/waitingPage', '/forgot-password']);

test('students can open their pages', function () {
    $this->actingAs($this->student);

    foreach ([
        route('dashboard'),
        route('classesCalendar.show'),
        route('calendar.create'),
        route('userClasses.show'),
        route('myClass.show', $this->class),
        route('myCourse.show', $this->course),
        route('myLesson.show', $this->lesson),
        route('user.profile'),
        route('profile.edit'),
        route('masterClasses'),
        route('payment.status', Payment::create(['user_id' => $this->student->id, 'classe_id' => $this->class->id, 'amount' => 4500, 'currency' => 'usd', 'expires_at' => now()])->refresh()),
    ] as $url) {
        expect($this->get($url)->status())->toBe(200, $url);
    }
});

test('coaches can open their pages', function () {
    $this->actingAs($this->coach);

    foreach ([
        route('dashboard'),
        route('coach.show'),
        route('classes.show'),
        route('classe.show', $this->class),
        route('course.show', $this->course),
        route('lesson.show', $this->lesson),
        route('masterClasses'),
    ] as $url) {
        expect($this->get($url)->status())->toBe(200, $url);
    }
});

test('admins can open their pages', function () {
    User::factory()->create(['isApproved' => false]);
    $this->actingAs($this->admin);

    foreach ([
        route('dashboard'),
        route('admin.users'),
        route('admin.allUsers'),
        route('masterClasses'),
    ] as $url) {
        expect($this->get($url)->status())->toBe(200, $url);
    }
});
