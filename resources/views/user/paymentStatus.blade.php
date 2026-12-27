@php($status = $payment->status)
<x-app-layout>
    @if ($status === App\Enums\PaymentStatus::Pending)
        {{-- The webhook usually arrives within seconds. --}}
        <meta http-equiv="refresh" content="5">
    @endif

    <div class="max-w-xl mx-auto px-4 py-16">
        @include('layouts.flash')

        @if ($status === App\Enums\PaymentStatus::Paid)
            <h1 class="text-2xl font-semibold text-gray-800 mb-4">Payment received</h1>
            <p class="text-gray-600 mb-6">You are in {{ $class->name }}. We received {{ Number::currency($payment->amount / 100, $payment->currency) }}.</p>
            <a class="underline" href="{{ route('myClass.show', $class) }}">Go to the class</a>
        @elseif ($status === App\Enums\PaymentStatus::Pending)
            <h1 class="text-2xl font-semibold text-gray-800 mb-4">Waiting for Stripe to confirm</h1>
            <p class="text-gray-600 mb-6">Your seat in {{ $class->name }} is reserved. This page updates by itself.</p>
            @if ($payment->isOpen())
                <p class="mb-2"><a class="underline" href="{{ $payment->checkout_url }}">Not paid yet? Continue to payment</a></p>
                <p><a class="underline" href="{{ route('payment.cancel', $payment) }}">Cancel and give the seat back</a></p>
            @endif
        @else
            <h1 class="text-2xl font-semibold text-gray-800 mb-4">Payment not completed</h1>
            <p class="text-gray-600 mb-6">You were not charged and your seat in {{ $class->name }} was given back.</p>
            <a class="underline" href="{{ route('classesCalendar.show') }}">Back to the classes</a>
        @endif
    </div>
</x-app-layout>
