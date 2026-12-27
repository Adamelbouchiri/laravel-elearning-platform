<?php

namespace Tests\Support;

use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

/**
 * Answers like Stripe would, without any network call, and remembers what was asked.
 */
class FakeStripe implements ClientInterface
{
    public const WEBHOOK_SECRET = 'webhook-secret-for-tests';

    /** @var array<int, array{method: string, url: string, params: array}> */
    public array $requests = [];

    /** Set to true to make every call fail, like an outage. */
    public bool $down = false;

    /** What Stripe says about a session when it is asked to expire it. */
    public bool $sessionAlreadyPaid = false;

    public static function install(): self
    {
        config([
            'stripe.sk' => 'fake-key-for-tests',
            'stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);

        ApiRequestor::setHttpClient($fake = new self);

        return $fake;
    }

    public static function uninstall(): void
    {
        ApiRequestor::setHttpClient(null);
    }

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $this->requests[] = ['method' => $method, 'url' => $absUrl, 'params' => $params];

        if ($this->down) {
            return [json_encode(['error' => ['type' => 'api_error', 'message' => 'Stripe is down']]), 500, []];
        }

        if (str_ends_with($absUrl, '/expire')) {
            if ($this->sessionAlreadyPaid) {
                return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'Only open sessions can be expired']]), 400, []];
            }

            return [json_encode(['id' => 'cs_fake', 'object' => 'checkout.session', 'status' => 'expired']), 200, []];
        }

        $number = count($this->created());

        return [json_encode([
            'id' => "cs_fake_{$number}",
            'object' => 'checkout.session',
            'status' => 'open',
            'url' => "https://checkout.stripe.test/cs_fake_{$number}",
        ]), 200, []];
    }

    /** The checkout sessions the app asked Stripe to create. */
    public function created(): array
    {
        return array_values(array_filter(
            $this->requests,
            fn (array $request) => str_ends_with($request['url'], '/v1/checkout/sessions'),
        ));
    }
}
