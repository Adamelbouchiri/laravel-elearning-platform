<?php

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

/*
| Attack: register, use "Forgot password" to get a password without any admin,
| then log in and use the whole site.
*/

test('unapproved users cannot reach any protected page', function (string $role, string $url) {
    $this->actingAs(makeUser($role, ['isApproved' => false]))
        ->get($url)
        ->assertRedirect(route('waiting'));
})->with([
    ['user', '/dashboard'],
    ['user', '/profile'],
    ['user', '/My-classes'],
    ['user', '/classes/calendar'],
    ['user', '/user/profile'],
    ['user', '/Master-Classes'],
    ['coach', '/classes'],
    ['coach', '/create-class'],
    ['admin', '/users'],
]);

test('every signed-in page checks approval', function () {
    $unprotected = collect(app('router')->getRoutes())
        ->filter(fn ($route) => in_array('auth', $route->gatherMiddleware()))
        ->reject(fn ($route) => in_array('approved', $route->gatherMiddleware()))
        ->map(fn ($route) => $route->uri())
        ->values()
        ->all();

    // Someone who is waiting may still log out.
    expect($unprotected)->toBe(['logout']);
});

test('unapproved users cannot log in even with the right password', function () {
    $user = makeUser('user', ['isApproved' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('unapproved users cannot get a password reset link', function () {
    Notification::fake();
    $user = makeUser('user', ['isApproved' => false, 'password' => null]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertNothingSent();
});

test('approved users can still get a password reset link', function () {
    Notification::fake();
    $user = makeUser();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});
