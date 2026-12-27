<?php

use App\Mail\AccountApproved;
use App\Models\Classe;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeStripe;

/*
| The whole way of one student, only through the pages and forms of the site:
| register, get approved, pay, finish the lessons, pass the project.
*/

afterEach(fn () => FakeStripe::uninstall());

test('a student registers, gets approved, pays, finishes the lessons and passes the project', function () {
    Mail::fake();
    Storage::fake('local');
    FakeStripe::install();

    // A coach prepares a paid class with two lessons and a project.
    $this->actingAs(makeUser('coach'));
    $this->post(route('class.store'), [
        'name' => 'Laravel From Zero', 'seats' => 3, 'premium' => 1, 'price' => '45.00',
        'startTime' => now()->addDay()->format('Y-m-d\TH:i'),
        'endTime' => now()->addMonth()->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();
    $class = Classe::sole();

    $this->post(route('course.store'), ['name' => 'Routing', 'classe_id' => $class->id])->assertSessionHasNoErrors();
    $course = $class->courses()->sole();

    foreach (['Routes', 'Forms'] as $name) {
        $this->post(route('lesson.store'), [
            'name' => $name, 'description' => 'About this lesson', 'course_id' => $course->id,
            'content' => UploadedFile::fake()->image('lesson.png'),
        ])->assertSessionHasNoErrors();
    }
    [$first, $second] = $course->lessons()->get();

    $this->post(route('course.projectStore'), [
        'question' => 'Which file holds the web routes', 'answer' => 'routes/web.php', 'course_id' => $course->id,
    ])->assertSessionHasNoErrors();
    auth()->logout();

    // Register. Without approval there is no way in.
    $this->post(route('register'), ['name' => 'Robin Vale', 'email' => 'robin@example.test'])->assertRedirect(route('waiting'));
    $student = User::firstWhere('email', 'robin@example.test');
    $this->get(route('dashboard'))->assertRedirect(route('login'));

    // An admin approves, and the email brings the link to set a password.
    $this->actingAs(makeUser('admin'))->get(route('dashboard'))->assertSee('Robin Vale');
    $this->post(route('admin.approveUser', $student))->assertSessionHas('success');
    auth()->logout();

    $html = '';
    Mail::assertSent(AccountApproved::class, function (AccountApproved $mail) use (&$html) {
        $html = $mail->render();

        return $mail->hasTo('robin@example.test');
    });
    preg_match('/href="([^"]*set-password[^"]*)"/', $html, $match);

    $this->post(html_entity_decode($match[1]), ['password' => 'a-good-password', 'password_confirmation' => 'a-good-password'])
        ->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => 'robin@example.test', 'password' => 'a-good-password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($student);
    $this->get(route('dashboard'))->assertSee('Choose your first class');

    // Pay. Coming back from Stripe opens nothing, only the webhook does.
    $this->post(route('classe.pay', $class))->assertRedirectContains('https://checkout.stripe.test/');
    $payment = Payment::sole();
    $this->get(route('payment.status', $payment))->assertSee('Waiting for Stripe');
    $this->get(route('myLesson.show', $first))->assertForbidden();

    sendWebhook('checkout.session.completed', $payment)->assertOk();
    $this->get(route('payment.status', $payment))->assertSee('You are in');
    expect($class->fresh()->seats)->toBe(2);

    // Finish the lessons in order.
    $this->get(route('dashboard'))->assertSee(route('myLesson.show', $first));
    $this->get(route('myLesson.show', $second))->assertForbidden();
    $this->get(route('myLesson.show', $first))->assertOk();
    $this->get(route('lesson.file', $first))->assertOk();
    $this->post(route('lesson.complete'), ['lesson_id' => $first->id])->assertRedirect(route('myLesson.show', $second));
    $this->post(route('lesson.complete'), ['lesson_id' => $second->id])->assertRedirect(route('myCourse.show', $course));

    // Pass the project, at the second try.
    $answer = fn (string $text) => $this->post(route('course.checkProject'), ['course_id' => $course->id, 'answer' => $text]);
    $answer('web.php')->assertSessionHas('error');
    $this->get(route('user.profile'))->assertSee('No completed courses yet');
    $answer('routes/web.php')->assertSessionHas('success');

    $this->get(route('user.profile'))->assertSee('Routing')->assertSee('Completed on '.now()->format('j F Y'));
});
