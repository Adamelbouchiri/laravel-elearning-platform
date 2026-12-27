<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register and wait for approval', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);

    $response->assertRedirect(route('waiting', absolute: false));
    $this->assertGuest();

    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
        'role' => 'user',
        'isApproved' => false,
        'password' => null,
    ]);
});
