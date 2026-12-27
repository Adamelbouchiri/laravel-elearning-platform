<?php

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

test('the demo has every role, free and paid classes, and lesson files', function () {
    $this->seed(DemoSeeder::class);

    expect(User::where('role', UserRole::Admin)->count())->toBe(1)
        ->and(User::where('role', UserRole::Coach)->count())->toBe(2)
        ->and(User::where('role', UserRole::Student)->where('isApproved', true)->count())->toBe(5)
        ->and(User::where('isApproved', false)->count())->toBe(2)
        ->and(Classe::where('isPremium', true)->count())->toBe(2)
        ->and(Classe::where('isPremium', false)->count())->toBe(2)
        ->and(Classe::where('name', 'Web Basics')->sole()->seats)->toBe(6)
        ->and(Payment::sole()->status)->toBe(PaymentStatus::Paid);

    foreach (Lesson::all() as $lesson) {
        expect(Storage::disk('local')->mimeType($lesson->filePath()))->toBe('application/pdf');
    }
});

test('a demo student can log in, open the paid class and continue where they stopped', function () {
    $this->seed(DemoSeeder::class);
    $this->post('/login', ['email' => 'mateo@demo.test', 'password' => 'password'])->assertRedirect(route('dashboard'));

    $lessons = Lesson::whereRelation('course', 'name', 'HTML')->orderBy('position')->get();

    $this->get(route('myClass.show', Classe::where('name', 'Laravel From Zero')->sole()))->assertOk();
    $this->get(route('myLesson.show', $lessons[1]))->assertOk();
    $this->get(route('lesson.file', $lessons[1]))->assertOk();
    $this->get(route('myLesson.show', $lessons[2]))->assertForbidden();
});

test('the demo keeps an existing admin and is not added twice', function () {
    $admin = makeUser('admin');
    $this->seed(DemoSeeder::class);

    expect(User::where('role', UserRole::Admin)->sole()->id)->toBe($admin->id)
        ->and(fn () => $this->seed(DemoSeeder::class))->toThrow(RuntimeException::class);
});

test('the demo refuses to run in production', function () {
    $this->app['env'] = 'production';

    expect(fn () => app(DemoSeeder::class)->run())->toThrow(RuntimeException::class);
    expect(User::count())->toBe(0);
});
