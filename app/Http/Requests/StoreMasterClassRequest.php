<?php

namespace App\Http\Requests;

use App\Models\MasterClass;
use Illuminate\Foundation\Http\FormRequest;

class StoreMasterClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MasterClass::class);
    }

    public function rules(): array
    {
        return [
            'start' => 'required|date|after_or_equal:today',
            'end' => 'required|date|after:start',
        ];
    }
}
