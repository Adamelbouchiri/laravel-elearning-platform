<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Exceptions\EnrollmentException;
use App\Models\Classe;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

/**
 * Paid classes: reserve a seat, send the student to Stripe, and open the class
 * when Stripe confirms the payment through the webhook.
 *
 * Every method that changes a seat locks the class first and the payment
 * second, so two requests can never wait for each other.
 */
class CheckoutService
{
    /** Stripe does not accept less than 30 minutes. */
    private const SESSION_MINUTES = 31;

    public function __construct(private EnrollmentService $enrollment) {}

    /** Reserves a seat and opens a checkout, or returns the one still running. */
    public function start(User $student, Classe $class): Payment
    {
        [$payment, $isNew] = DB::transaction(function () use ($student, $class) {
            $class = $this->enrollment->lock($class);

            if (! $class->isPremium) {
                throw EnrollmentException::isFree();
            }

            if (! $class->price) {
                throw EnrollmentException::noPrice();
            }

            $this->releaseAbandoned($class);

            $running = $this->pendingFor($class)->where('user_id', $student->id)->first();
            if ($running) {
                return [$running, false];
            }

            $this->enrollment->takeSeat($student, $class);

            return [Payment::create([
                'user_id' => $student->id,
                'classe_id' => $class->id,
                'status' => PaymentStatus::Pending,
                'amount' => $class->price,
                'currency' => $class->currency,
                'expires_at' => now()->addMinutes(self::SESSION_MINUTES),
            ]), true];
        });

        // Stripe is called after the transaction, so a slow answer blocks nobody.
        return $isNew ? $this->openAtStripe($payment, $student, $class) : $payment;
    }

    /** The student came back without paying. */
    public function cancel(Payment $payment): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            return;
        }

        if ($payment->stripe_session_id) {
            try {
                $this->stripe()->checkout->sessions->expire($payment->stripe_session_id);
            } catch (ApiErrorException $e) {
                // Already paid or already closed: the webhook tells us which.
                Log::info('Checkout could not be cancelled', ['payment' => $payment->id, 'reason' => $e->getMessage()]);

                return;
            }
        }

        $this->release($payment);
    }

    /** Stripe has the money: put the student in the class. Safe to call twice. */
    public function fulfil(Session $session): void
    {
        $payment = Payment::where('stripe_session_id', $session->id)->first();

        if (! $payment) {
            Log::warning('Webhook for an unknown checkout', ['session' => $session->id]);

            return;
        }

        if ($session->amount_total !== $payment->amount || $session->currency !== $payment->currency) {
            Log::critical('Paid amount does not match the price', ['payment' => $payment->id]);

            return;
        }

        DB::transaction(function () use ($payment) {
            $class = $this->enrollment->lock($payment->classe);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === PaymentStatus::Paid) {
                return;
            }

            if ($payment->status === PaymentStatus::Cancelled || ! $payment->user) {
                // The seat is gone or the account was deleted: someone must refund this.
                Log::critical('Payment received that needs a refund', ['payment' => $payment->id]);

                // A deleted account still holds its seat here.
                if ($payment->status === PaymentStatus::Pending) {
                    $payment->update(['status' => PaymentStatus::Cancelled]);
                    $this->enrollment->releaseSeat($class);
                }

                return;
            }

            // The seat was already taken when the checkout started.
            $payment->user->classes()->syncWithoutDetaching([$class->id => ['isPaid' => true]]);
            $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
        });
    }

    /** The checkout expired or the payment failed. Safe to call twice. */
    public function releaseSession(Session $session): void
    {
        $payment = Payment::where('stripe_session_id', $session->id)->first();

        if ($payment) {
            $this->release($payment);
        }
    }

    private function openAtStripe(Payment $payment, User $student, Classe $class): Payment
    {
        try {
            $session = $this->stripe()->checkout->sessions->create([
                'mode' => 'payment',
                'customer_email' => $student->email,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $payment->currency,
                        'unit_amount' => $payment->amount,
                        'product_data' => ['name' => $class->name],
                    ],
                ]],
                'metadata' => ['payment_id' => $payment->id],
                'expires_at' => $payment->expires_at->getTimestamp(),
                'success_url' => route('payment.status', $payment),
                'cancel_url' => route('payment.cancel', $payment),
            ]);
        } catch (ApiErrorException $e) {
            report($e);
            $this->release($payment);

            throw EnrollmentException::paymentUnavailable();
        }

        $payment->update([
            'stripe_session_id' => $session->id,
            'checkout_url' => $session->url,
        ]);

        return $payment;
    }

    /** Gives the seat back exactly once. */
    private function release(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $class = $this->enrollment->lock($payment->classe);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::Pending) {
                return;
            }

            $payment->update(['status' => PaymentStatus::Cancelled]);
            $this->enrollment->releaseSeat($class);
        });
    }

    /**
     * Seats held by a request that died before Stripe answered. The student
     * never got a link, so nothing can be paid anymore. Seats of real
     * checkouts wait for Stripe to say that the session expired.
     */
    private function releaseAbandoned(Classe $class): void
    {
        $this->pendingFor($class)
            ->whereNull('stripe_session_id')
            ->where('created_at', '<', now()->subMinutes(5))
            ->get()
            ->each(fn (Payment $payment) => $this->release($payment));
    }

    private function pendingFor(Classe $class)
    {
        return Payment::where('classe_id', $class->id)->where('status', PaymentStatus::Pending);
    }

    private function stripe(): StripeClient
    {
        return new StripeClient(['api_key' => config('stripe.sk') ?: null]);
    }
}
