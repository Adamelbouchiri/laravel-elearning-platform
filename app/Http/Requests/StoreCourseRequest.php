<?php

namespace App\Http\Requests;

use App\Models\Classe;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $class = Classe::find($this->input('classe_id'));

        return $class === null || $this->user()->can('manage', $class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'classe_id' => 'required|integer|exists:classes,id',
        ];
    }
}
