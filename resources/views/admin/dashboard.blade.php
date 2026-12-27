@php
    $most = max(1, $weeks->max('count'));
@endphp
<x-app-layout title="Overview">
    <div class="px-5 pt-2 sm:px-0">
        <p class="text-lg"><span data-greeting>Welcome</span>, {{ auth()->user()->name }}</p>
        <h1 class="mt-1">{{ $waitingCount === 0 ? 'Nobody is waiting' : $waitingCount.' '.($waitingCount === 1 ? 'person is' : 'people are').' waiting for you' }}</h1>
    </div>

    <dl class="figures">
        <div><dt>Students</dt><dd>{{ Number::format($studentCount) }}</dd></div>
        <div><dt>Coaches</dt><dd>{{ Number::format($coachCount) }}</dd></div>
        <div><dt>Open classes</dt><dd>{{ Number::format($classCount) }}</dd></div>
        <div><dt>Paid by students</dt><dd>@forelse ($income as $amount)<span class="block">{{ $amount }}</span>@empty Nothing yet @endforelse</dd></div>
    </dl>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-x-10 gap-y-12 @4xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
        <section class="sheet lamp @4xl:px-10">
            <h2>Approvals</h2>
            @if ($waiting->isEmpty())
                <p class="mt-3 max-w-prose">Every registration has an answer. New ones appear here.</p>
                <x-button :href="route('admin.allUsers')" variant="quiet" icon="users" class="mt-6">See all users</x-button>
            @else
                <ul class="rows mt-5">
                    @foreach ($waiting as $user)
                        <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                            <div class="min-w-0 [overflow-wrap:anywhere]">
                                <h3>{{ $user->name }}</h3>
                                <p class="muted">{{ $user->email }}<br>Registered {{ $user->created_at->diffForHumans() }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.approveUser', $user) }}">
                                @csrf
                                <x-button data-busy="Approving…" aria-label="Approve {{ $user->name }}">Approve</x-button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                @if ($waitingCount > $waiting->count())
                    <p class="border-t border-crease pt-5"><a href="{{ route('admin.users') }}" class="link">See all {{ $waitingCount }} people</a></p>
                @endif
            @endif
        </section>

        <section class="px-5 sm:px-0">
            <h2>New registrations</h2>
            <p class="mt-1">{{ $weeks->sum('count') }} in the last {{ $weeks->count() }} weeks</p>
            <div class="mt-6 flex h-44 items-end gap-0.5 border-b border-mist" aria-hidden="true">
                @foreach ($weeks as $week)
                    <div class="group relative flex h-full flex-1 flex-col items-center justify-end">
                        <span @class(['pb-1 font-semibold text-white', 'opacity-0 group-hover:opacity-100' => ! $loop->last && $week['count'] !== $most])>{{ $week['count'] }}</span>
                        <div class="bar w-6 max-w-[80%] rounded-t bg-brass group-hover:bg-[#f8d784]" style="--i: {{ $loop->index }}; height: {{ round($week['count'] / $most * 82, 1) }}%"></div>
                        <span class="pointer-events-none absolute top-full z-1 mt-1 hidden whitespace-nowrap rounded bg-lit px-2 text-base text-ink group-hover:block">Week of {{ $week['start']->format('j M') }}</span>
                    </div>
                @endforeach
            </div>
            <p class="mt-2 flex justify-between" aria-hidden="true"><span>{{ $weeks->first()['start']->format('j M') }}</span><span>This week</span></p>
            <details class="mt-2">
                <summary>Show the numbers</summary>
                <x-table label="New registrations per week" :columns="['Week of', 'Registrations']" class="mt-2">
                    @foreach ($weeks as $week)
                        <tr><td>{{ $week['start']->format('j F Y') }}</td><td>{{ $week['count'] }}</td></tr>
                    @endforeach
                </x-table>
            </details>
        </section>

        <section class="px-5 sm:px-0">
            <h2 class="mb-4">How full the classes are</h2>
            @if ($classes->isEmpty())
                <p class="border-t border-seam pt-5">No class is open or planned. Coaches create them.</p>
            @else
                <ul>
                    @foreach ($classes as $class)
                        @php
                            $places = $class->users_count + $class->seats;
                        @endphp
                        <x-book :number="$class->id" :title="$class->name">
                            <div class="grid items-end gap-x-8 gap-y-2 sm:grid-cols-2">
                                <p>{{ $class->coach->name }}<br>{{ $class->start->isFuture() ? 'Starts '.$class->start->format('j F') : 'Until '.$class->end->format('j F') }}</p>
                                <div>
                                    <p>{{ $class->seats === 0 ? 'Full, ' : '' }}{{ $class->users_count }} of {{ $places }} {{ Str::plural('seat', $places) }} taken</p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-(--track)" aria-hidden="true"><div class="fill h-full rounded-full bg-(--mark)" style="width: {{ $places ? round($class->users_count / $places * 100) : 0 }}%"></div></div>
                                </div>
                            </div>
                        </x-book>
                    @endforeach
                </ul>
                @if ($classCount > $classes->count())
                    <p class="mt-4">The next {{ $classes->count() }} of {{ $classCount }} open classes.</p>
                @endif
            @endif
        </section>

        <section class="px-5 sm:px-0">
            <h2 class="mb-4">Latest payments</h2>
            @if ($payments->isEmpty())
                <p class="border-t border-seam pt-5">No payments yet. They appear here when Stripe confirms them.</p>
            @else
                <ul class="rows">
                    @foreach ($payments as $payment)
                        <li class="flex justify-between gap-5">
                            <p class="min-w-0 [overflow-wrap:anywhere]"><span class="font-semibold text-white">{{ $payment->user?->name ?? 'Deleted account' }}</span><br>{{ $payment->classe?->name }}@if ($payment->paid_at), {{ $payment->paid_at->format('j F') }}@endif</p>
                            <p class="shrink-0 font-semibold text-white">{{ Number::currency($payment->amount / 100, $payment->currency) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
