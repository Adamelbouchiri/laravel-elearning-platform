<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClasseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'seats' => 'required|integer|min:1|max:10',
            'premium' => 'required|boolean',
            'price' => 'exclude_unless:premium,1|required|decimal:0,2|min:0.5|max:9999.99',
            'startTime' => 'required|date|after_or_equal:today',
            'endTime' => 'required|date|after:startTime',
        ];
    }

    /** The form fields as the columns of the classes table. */
    public function classe(): array
    {
        $isPremium = $this->boolean('premium');

        return [
            'name' => $this->validated('name'),
            'seats' => $this->validated('seats'),
            'isPremium' => $isPremium,
            // The form uses 45.00, the database and Stripe use 4500.
            'price' => $isPremium ? (int) round($this->float('price') * 100) : null,
            'currency' => config('stripe.currency'),
            'start' => $this->date('startTime'),
            'end' => $this->date('endTime'),
        ];
    }
}
