<?php

use App\Models\Classe;
use App\Models\User;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

afterEach(fn () => ApiRequestor::setHttpClient(null));

test('paying for a class redirects to Stripe checkout', function () {
    config(['stripe.sk' => 'fake-key-for-tests']);

    // Answers like Stripe would, without any network call.
    $stripe = new class implements ClientInterface
    {
        public array $requests = [];

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
        {
            $this->requests[] = compact('method', 'absUrl', 'params');

            return [json_encode([
                'id' => 'cs_fake',
                'object' => 'checkout.session',
                'url' => 'https://checkout.stripe.test/cs_fake',
            ]), 200, []];
        }
    };
    ApiRequestor::setHttpClient($stripe);

    $coach = User::factory()->create(['role' => 'coach', 'isApproved' => true]);
    $student = User::factory()->create(['role' => 'user', 'isApproved' => true]);
    $class = Classe::create([
        'name' => 'Advanced PHP',
        'seats' => 5,
        'coach_id' => $coach->id,
        'isPremium' => true,
        'price' => 4500,
        'start' => now()->addDay(),
        'end' => now()->addMonth(),
    ]);

    $this->actingAs($student)
        ->post(route('classe.pay', $class))
        ->assertRedirect('https://checkout.stripe.test/cs_fake');

    expect($stripe->requests)->toHaveCount(1)
        ->and($stripe->requests[0]['absUrl'])->toEndWith('/v1/checkout/sessions')
        ->and($stripe->requests[0]['params']['mode'])->toBe('payment');
});
