<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Deletes an account and gives its seats back to the classes. */
class AccountService
{
    public function __construct(
        private EnrollmentService $enrollment,
        private CheckoutService $checkout,
    ) {}

    public function delete(User $user): void
    {
        // Close running checkouts first, so nobody pays for an account that is gone.
        // One that Stripe cannot close keeps its seat until the webhook arrives.
        Payment::where('user_id', $user->id)
            ->where('status', PaymentStatus::Pending)
            ->get()
            ->each(fn (Payment $payment) => $this->checkout->cancel($payment));

        DB::transaction(function () use ($user) {
            // Always in the same order, so two requests never wait for each other.
            foreach ($user->classes()->orderBy('classes.id')->get() as $class) {
                $this->enrollment->releaseSeat($this->enrollment->lock($class));
            }

            $user->delete();
        });
    }
}
