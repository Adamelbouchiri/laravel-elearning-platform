<?php

namespace App\Http\Controllers;

use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, CheckoutService $checkout): Response
    {
        $secret = config('stripe.webhook_secret');

        // With an empty secret anyone could sign a message, so refuse everything.
        abort_if(blank($secret), 500, 'The Stripe webhook secret is not configured.');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            abort(400, 'Invalid webhook.');
        }

        $session = $event->data->object;

        match ($event->type) {
            // Slow payment methods complete the checkout before the money arrives.
            'checkout.session.completed' => $session->payment_status === 'paid' && $checkout->fulfil($session),
            'checkout.session.async_payment_succeeded' => $checkout->fulfil($session),
            'checkout.session.expired',
            'checkout.session.async_payment_failed' => $checkout->releaseSession($session),
            default => null,
        };

        return response()->noContent(200);
    }
}
