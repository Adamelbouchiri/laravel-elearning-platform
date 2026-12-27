<?php

namespace App\Enums;

enum PaymentStatus: string
{
    /** A seat is reserved while the student is at Stripe. */
    case Pending = 'pending';

    /** Stripe confirmed the money and the student is in the class. */
    case Paid = 'paid';

    /** Cancelled, expired or failed. The seat was given back. */
    case Cancelled = 'cancelled';
}
