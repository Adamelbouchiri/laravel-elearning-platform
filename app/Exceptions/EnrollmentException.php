<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/** A student cannot take a seat. The message is safe to show to the user. */
class EnrollmentException extends RuntimeException
{
    /** Expected situations, not worth a line in the log. */
    public function report(): bool
    {
        return true;
    }

    public function render(): RedirectResponse
    {
        return back()->with('error', $this->getMessage());
    }

    public static function full(): self
    {
        return new self('No seats available for this class.');
    }

    public static function ended(): self
    {
        return new self('This class has ended. Nobody can join it anymore.');
    }

    public static function alreadyEnrolled(): self
    {
        return new self('This student is already in this class.');
    }

    public static function needsPayment(): self
    {
        return new self('This is a paid class. Students join it by paying.');
    }

    public static function noPrice(): self
    {
        return new self('This class has no price yet. Please ask the coach.');
    }

    public static function paymentUnavailable(): self
    {
        return new self('We could not reach the payment service. You were not charged. Please try again.');
    }

    public static function isFree(): self
    {
        return new self('This class is free, no payment is needed.');
    }
}
