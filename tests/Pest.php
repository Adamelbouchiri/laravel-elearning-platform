<?php

use App\Models\Classe;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeStripe;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function makeUser(string $role = 'user', array $attributes = []): User
{
    return User::factory()->create(['role' => $role, 'isApproved' => true, ...$attributes]);
}

function makeClass(array $attributes = []): Classe
{
    return Classe::create([
        'name' => 'Web Basics',
        'seats' => 5,
        'coach_id' => $attributes['coach_id'] ?? makeUser('coach')->id,
        'isPremium' => false,
        'start' => now()->addDay(),
        'end' => now()->addMonth(),
        ...$attributes,
    ]);
}

function makePaidClass(array $attributes = []): Classe
{
    return makeClass(['isPremium' => true, 'price' => 4500, 'currency' => 'usd', ...$attributes]);
}

function makeCourse(Classe $class, int $lessons = 0): Course
{
    $course = Course::create(['name' => 'HTML', 'classe_id' => $class->id]);

    for ($i = 1; $i <= $lessons; $i++) {
        makeLesson($course, ['name' => "Lesson {$i}"]);
    }

    return $course->load('lessons');
}

function makeLesson(Course $course, array $attributes = []): Lesson
{
    return Lesson::create([
        'name' => 'Lesson',
        'description' => 'About this lesson',
        'course_id' => $course->id,
        'content' => 'file.png',
        ...$attributes,
    ]);
}

/** Puts a student in a class directly, without going through the app. */
function enroll(User $student, Classe $class, bool $paid = false): void
{
    $student->classes()->attach($class, ['isPaid' => $paid]);
}

/** Sends a webhook the way Stripe does, signed with the given secret. */
function sendWebhook(string $type, Payment $payment, array $session = [], string $secret = FakeStripe::WEBHOOK_SECRET)
{
    $payload = json_encode([
        'id' => 'evt_fake',
        'object' => 'event',
        'type' => $type,
        'data' => ['object' => [
            'id' => $payment->stripe_session_id,
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => $payment->amount,
            'currency' => $payment->currency,
            ...$session,
        ]],
    ]);
    $time = time();
    $signature = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", $secret);

    return test()->call('POST', '/stripe/webhook', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $payload);
}
