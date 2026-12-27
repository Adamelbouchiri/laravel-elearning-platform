<?php

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/*
| Attack: a password sent by email stays readable forever in every inbox,
| backup and mail server it passed through.
*/

/** Approves the user as an admin and returns the link found in the email. */
function approveAndGetLink(User $user): string
{
    Mail::fake();
    test()->actingAs(makeUser('admin'))->post(route('admin.approveUser', $user))->assertSessionHas('success');
    auth()->logout();

    $html = '';
    Mail::assertSent(function (Mailable $mail) use ($user, &$html) {
        $html = $mail->render();

        return $mail->hasTo($user->email);
    });

    preg_match('/href="([^"]*set-password[^"]*)"/', $html, $match);

    return html_entity_decode($match[1] ?? '');
}

test('approval sends a link and no password', function () {
    $user = makeUser('user', ['isApproved' => false, 'password' => null]);

    $link = approveAndGetLink($user);

    expect($link)->toContain('signature=')
        ->and((bool) $user->fresh()->isApproved)->toBeTrue()
        ->and($user->fresh()->password)->toBeNull();
});

test('the link lets the user choose a password once', function () {
    $user = makeUser('user', ['isApproved' => false, 'password' => null]);
    $link = approveAndGetLink($user);

    $this->get($link)->assertOk();
    $this->post($link, ['password' => 'a-good-password', 'password_confirmation' => 'a-good-password'])
        ->assertRedirect(route('login'));

    expect(Hash::check('a-good-password', $user->fresh()->password))->toBeTrue();

    // Whoever finds the email later cannot use it again.
    $this->post($link, ['password' => 'stolen-password', 'password_confirmation' => 'stolen-password']);
    expect(Hash::check('a-good-password', $user->fresh()->password))->toBeTrue();
});

test('a changed or expired link does not work', function () {
    $user = makeUser('user', ['password' => null]);
    $victim = makeUser('user', ['password' => null]);
    $link = URL::temporarySignedRoute('password.setup', now()->addDays(3), ['user' => $user->id]);
    $new = ['password' => 'a-good-password', 'password_confirmation' => 'a-good-password'];

    $this->post(str_replace("set-password/{$user->id}", "set-password/{$victim->id}", $link), $new)
        ->assertRedirect(route('password.request'));
    expect($victim->fresh()->password)->toBeNull();

    $this->travel(4)->days();
    $this->post($link, $new)->assertRedirect(route('password.request'));
    expect($user->fresh()->password)->toBeNull();
});

test('approving someone twice sends nothing and keeps their password', function () {
    Mail::fake();
    $user = makeUser();
    $password = $user->password;

    $this->actingAs(makeUser('admin'))
        ->post(route('admin.approveUser', $user))
        ->assertSessionHas('error');

    Mail::assertNothingSent();
    expect($user->fresh()->password)->toBe($password);
});
