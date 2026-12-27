<?php

use App\Enums\PaymentStatus;
use App\Models\Classe;
use App\Models\Payment;
use Tests\Support\FakeStripe;

/*
| Attack: open the "payment successful" page, or send the request it makes,
| and get a paid class without paying.
*/

beforeEach(function () {
    $this->stripe = FakeStripe::install();
    $this->student = makeUser();
    $this->class = makePaidClass(['seats' => 5, 'price' => 1999]);
});

afterEach(fn () => FakeStripe::uninstall());

/** Starts a checkout as the student and returns the payment it created. */
function startCheckout(): Payment
{
    test()->actingAs(test()->student)->post(route('classe.pay', test()->class))->assertRedirect();

    return Payment::latest('id')->firstOrFail();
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

function isEnrolled(): bool
{
    return test()->class->users()->whereKey(test()->student->id)->wherePivot('isPaid', true)->exists();
}

test('checkout uses the price of the class and reserves a seat', function () {
    $payment = startCheckout();

    $params = $this->stripe->created()[0]['params'];
    expect($params['line_items'][0]['price_data']['unit_amount'])->toBe(1999)
        ->and($params['line_items'][0]['price_data']['currency'])->toBe('usd')
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->amount)->toBe(1999)
        ->and($this->class->fresh()->seats)->toBe(4)
        ->and(isEnrolled())->toBeFalse();
});

test('the payment page only shows the status and never gives access', function () {
    $payment = startCheckout();

    $page = $this->get(route('payment.status', $payment))->assertOk();

    $page->assertDontSee(route('classe.join'));
    expect(isEnrolled())->toBeFalse()
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

test('students cannot see or cancel the payment of someone else', function () {
    $payment = startCheckout();

    $this->actingAs(makeUser());
    $this->get(route('payment.status', $payment))->assertForbidden();
    $this->get(route('payment.cancel', $payment))->assertForbidden();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

test('a signed webhook enrols the student', function () {
    $payment = startCheckout();

    sendWebhook('checkout.session.completed', $payment)->assertOk();

    expect(isEnrolled())->toBeTrue()
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->class->fresh()->seats)->toBe(4);
});

test('the same webhook twice enrols once and takes one seat', function () {
    $payment = startCheckout();

    sendWebhook('checkout.session.completed', $payment)->assertOk();
    sendWebhook('checkout.session.completed', $payment)->assertOk();

    expect($this->class->users()->count())->toBe(1)
        ->and($this->class->fresh()->seats)->toBe(4);
});

test('a webhook with a wrong signature is refused', function () {
    $payment = startCheckout();

    sendWebhook('checkout.session.completed', $payment, secret: 'guessed')->assertBadRequest();

    expect(isEnrolled())->toBeFalse();
});

test('webhooks are refused while no secret is configured', function () {
    $payment = startCheckout();
    config(['stripe.webhook_secret' => '']);

    // Without this check, anyone could sign with an empty secret.
    sendWebhook('checkout.session.completed', $payment, secret: '')->assertServerError();

    expect(isEnrolled())->toBeFalse();
});

test('a wrong amount or currency does not enrol', function (array $session) {
    $payment = startCheckout();

    sendWebhook('checkout.session.completed', $payment, $session)->assertOk();

    expect(isEnrolled())->toBeFalse();
})->with([
    'amount' => [['amount_total' => 1]],
    'currency' => [['currency' => 'jpy']],
]);

test('slow payment methods enrol only when the money arrives', function () {
    $payment = startCheckout();

    sendWebhook('checkout.session.completed', $payment, ['payment_status' => 'unpaid'])->assertOk();
    expect(isEnrolled())->toBeFalse();

    sendWebhook('checkout.session.async_payment_succeeded', $payment)->assertOk();
    expect(isEnrolled())->toBeTrue();
});

test('the seat comes back once when a checkout ends without payment', function (string $event) {
    $payment = startCheckout();

    sendWebhook($event, $payment, ['payment_status' => 'unpaid'])->assertOk();
    sendWebhook($event, $payment, ['payment_status' => 'unpaid'])->assertOk();

    expect($this->class->fresh()->seats)->toBe(5)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Cancelled);
})->with(['checkout.session.expired', 'checkout.session.async_payment_failed']);

test('a late "expired" webhook does not undo a payment', function () {
    $payment = startCheckout();

    sendWebhook('checkout.session.completed', $payment);
    sendWebhook('checkout.session.expired', $payment);

    expect(isEnrolled())->toBeTrue()
        ->and($this->class->fresh()->seats)->toBe(4);
});

test('cancelling closes the checkout at Stripe and releases the seat', function () {
    $payment = startCheckout();

    $this->get(route('payment.cancel', $payment))->assertRedirect(route('payment.status', $payment));

    expect(end($this->stripe->requests)['url'])->toEndWith("/{$payment->stripe_session_id}/expire")
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Cancelled)
        ->and($this->class->fresh()->seats)->toBe(5);
});

test('cancelling keeps the seat when Stripe already took the payment', function () {
    $payment = startCheckout();
    $this->stripe->sessionAlreadyPaid = true;

    $this->get(route('payment.cancel', $payment));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($this->class->fresh()->seats)->toBe(4);
});

test('the seat comes back when Stripe cannot be reached', function () {
    $this->stripe->down = true;

    $this->actingAs($this->student)
        ->post(route('classe.pay', $this->class))
        ->assertSessionHas('error');

    expect($this->class->fresh()->seats)->toBe(5)
        ->and(Payment::sole()->status)->toBe(PaymentStatus::Cancelled);
});

test('paying again continues the open checkout instead of taking a second seat', function () {
    $first = startCheckout();
    $this->post(route('classe.pay', $this->class))->assertRedirect($first->checkout_url);

    expect(Payment::count())->toBe(1)
        ->and($this->stripe->created())->toHaveCount(1)
        ->and($this->class->fresh()->seats)->toBe(4);
});

test('checkout is refused for a full class, a free class and a class already joined', function () {
    $full = makePaidClass(['seats' => 0]);
    $free = makeClass();
    enroll($this->student, $this->class, paid: true);
    $this->actingAs($this->student);

    foreach ([$full, $free, $this->class] as $class) {
        $this->post(route('classe.pay', $class))->assertSessionHas('error');
    }

    expect($this->stripe->requests)->toBe([])
        ->and(Payment::count())->toBe(0);
});

test('coaches set the price in the form and it is stored in cents', function () {
    $form = [
        'name' => 'Paid class',
        'seats' => 5,
        'premium' => 1,
        'startTime' => now()->addDay()->format('Y-m-d\TH:i'),
        'endTime' => now()->addDays(2)->format('Y-m-d\TH:i'),
    ];
    $this->actingAs(makeUser('coach'));

    $this->post(route('class.store'), $form)->assertSessionHasErrors('price');
    $this->post(route('class.store'), [...$form, 'price' => '19.99'])->assertSessionHasNoErrors();

    $class = Classe::where('name', 'Paid class')->sole();
    expect($class->price)->toBe(1999)->and($class->currency)->toBe('usd');
});
