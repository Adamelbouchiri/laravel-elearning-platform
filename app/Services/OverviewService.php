<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/** What an admin wants to know at a glance. Everything is counted, nothing is stored. */
class OverviewService
{
    private const WEEKS = 8;

    /** @return array<string, mixed> */
    public function numbers(): array
    {
        $people = User::where('isApproved', true)->toBase()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $current = Classe::where('end', '>', now());

        return [
            'waiting' => User::where('isApproved', false)->oldest()->take(5)->get(),
            'waitingCount' => User::where('isApproved', false)->count(),
            'studentCount' => (int) $people->get(UserRole::Student->value, 0),
            'coachCount' => (int) $people->get(UserRole::Coach->value, 0),
            'classCount' => $current->clone()->count(),
            'income' => $this->income(),
            'weeks' => $this->registrationsPerWeek(),
            'classes' => $current->with('coach')->withCount('users')->orderBy('start')->take(5)->get(),
            'payments' => Payment::with(['user', 'classe'])->where('status', PaymentStatus::Paid)->latest('paid_at')->latest('id')->take(5)->get(),
        ];
    }

    /** @return Collection<int, string> one amount for each currency, because they cannot be added up */
    private function income(): Collection
    {
        return Payment::where('status', PaymentStatus::Paid)->toBase()
            ->selectRaw('currency, sum(amount) as total')->groupBy('currency')->orderBy('currency')->get()
            ->map(fn (object $row) => Number::currency($row->total / 100, $row->currency));
    }

    /** @return Collection<int, array{start: CarbonInterface, count: int}> the oldest week first, also the empty ones */
    private function registrationsPerWeek(): Collection
    {
        $first = now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $counts = User::where('created_at', '>=', $first)->pluck('created_at')
            ->countBy(fn (CarbonInterface $date) => $date->startOfWeek()->toDateString());

        return collect(range(0, self::WEEKS - 1))->map(function (int $week) use ($first, $counts) {
            $start = $first->copy()->addWeeks($week);

            return ['start' => $start, 'count' => $counts->get($start->toDateString(), 0)];
        });
    }
}
