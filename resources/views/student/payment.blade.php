@php
    $status = $payment->status;
@endphp
<x-app-layout title="Payment" narrow>
    @if ($status === App\Enums\PaymentStatus::Pending)
        {{-- The webhook usually arrives within seconds. --}}
        <x-slot:head><meta http-equiv="refresh" content="5"></x-slot:head>
    @endif

    <section class="sheet sm:px-12">
        @if ($status === App\Enums\PaymentStatus::Paid)
            <h1>You are in</h1>
            <p class="mt-5">We received {{ Number::currency($payment->amount / 100, $payment->currency) }} for {{ $class->name }} on {{ $payment->paid_at?->format('j F Y') }}.</p>
            <x-button :href="route('myClass.show', $class)" class="mt-8">Open the class</x-button>
        @elseif ($status === App\Enums\PaymentStatus::Pending)
            <h1>Waiting for Stripe</h1>
            <p class="mt-5">Your seat in {{ $class->name }} is reserved. When Stripe confirms the payment, this page changes by itself.</p>
            @if ($payment->isOpen())
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button :href="$payment->checkout_url">Continue to payment</x-button>
                    <x-button :href="route('payment.cancel', $payment)" variant="quiet">Cancel and free my seat</x-button>
                </div>
            @endif
        @else
            <h1>Payment not completed</h1>
            <p class="mt-5">You were not charged, and your seat in {{ $class->name }} is free again. You can start over whenever you like.</p>
            <x-button :href="route('classesCalendar.show')" class="mt-8">Back to the classes</x-button>
        @endif
    </section>
</x-app-layout>
