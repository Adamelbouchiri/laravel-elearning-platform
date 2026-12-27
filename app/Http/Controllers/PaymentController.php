<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Payment;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function store(Request $request, Classe $class, CheckoutService $checkout): RedirectResponse
    {
        $payment = $checkout->start($request->user(), $class);

        return $payment->isOpen()
            ? redirect()->away($payment->checkout_url)
            : redirect()->route('payment.status', $payment);
    }

    /** Only shows what the webhook decided. Opening this page changes nothing. */
    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        return view('user.paymentStatus', ['payment' => $payment, 'class' => $payment->classe]);
    }

    public function cancel(Payment $payment, CheckoutService $checkout): RedirectResponse
    {
        Gate::authorize('view', $payment);

        $checkout->cancel($payment);

        return redirect()->route('payment.status', $payment);
    }
}
