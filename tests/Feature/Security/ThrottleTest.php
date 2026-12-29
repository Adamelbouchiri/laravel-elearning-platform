<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;

/*
| Attack: a script fills the waiting list with fake people, or floods someone's
| inbox with password emails.
*/

test('guests can send these forms five times a minute', function (string $url) {
    Notification::fake();

    $send = fn (int $i) => $this->post($url, ['name' => 'Test User', 'email' => "person{$i}@example.com"]);

    foreach (range(1, 5) as $i) {
        $send($i)->assertRedirect();
    }

    $users = User::count();
    $send(6)->assertTooManyRequests();
    expect(User::count())->toBe($users);

    $this->travel(61)->seconds();
    $send(7)->assertRedirect();
})->with(['/register', '/forgot-password']);
