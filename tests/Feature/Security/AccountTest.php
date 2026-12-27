<?php

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

/*
| Attack: if any form ever passes its whole input to the model, adding
| role=admin to the request would make the sender an admin.
*/
test('role and approval cannot be mass assigned', function () {
    $user = User::create([
        'name' => 'Mallory',
        'email' => 'mallory@example.test',
        'role' => 'admin',
        'isApproved' => true,
    ])->fresh();

    expect($user->role)->toBe(UserRole::Student)
        ->and((bool) $user->isApproved)->toBeFalse();
});

test('the seeder takes the admin account from the configuration', function () {
    config(['app.admin' => [
        'name' => 'Site Admin',
        'email' => 'admin@example.test',
        'password' => 'from-the-env-file',
    ]]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('role', 'admin')->sole();
    expect($admin->email)->toBe('admin@example.test')
        ->and(Hash::check('from-the-env-file', $admin->password))->toBeTrue()
        ->and((bool) $admin->isApproved)->toBeTrue();
});

test('the seeder refuses to create an admin without a password', function () {
    config(['app.admin' => ['name' => 'Site Admin', 'email' => 'admin@example.test', 'password' => null]]);

    expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(RuntimeException::class);
    expect(User::count())->toBe(0);
});

test('making a user a coach never demotes an admin', function () {
    $otherAdmin = makeUser('admin');

    $this->actingAs(makeUser('admin'))->post(route('admin.coachUser', $otherAdmin));

    expect($otherAdmin->fresh()->role)->toBe(UserRole::Admin);
});

test('a coach with classes cannot delete the account and take the classes away', function () {
    $coach = makeUser('coach');
    makeClass(['coach_id' => $coach->id]);

    $this->actingAs($coach)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect(User::find($coach->id))->not->toBeNull()
        ->and(Classe::count())->toBe(1);
});
