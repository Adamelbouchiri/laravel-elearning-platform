<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Classe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $class = Classe::find($this->input('class_id'));

        // An unknown class is a validation error, not a permission problem.
        return $class === null || $this->user()->can('manage', $class);
    }

    public function rules(): array
    {
        return [
            'class_id' => 'required|integer|exists:classes,id',
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Student->value)->where('isApproved', true),
            ],
        ];
    }
}
