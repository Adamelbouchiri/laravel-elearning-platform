<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;

/** The calendars ask only for the dates they show. */
class CalendarRangeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ];
    }

    /** Keeps what happens at least partly between the two dates. */
    public function visible(Builder $query): void
    {
        $query
            ->when($this->date('from'), fn (Builder $query, $from) => $query->where('end', '>', $from))
            ->when($this->date('to'), fn (Builder $query, $to) => $query->where('start', '<', $to));
    }
}
