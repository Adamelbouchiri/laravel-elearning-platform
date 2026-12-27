<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinClasseRequest extends FormRequest
{
    public function rules(): array
    {
        return ['class_id' => 'required|integer|exists:classes,id'];
    }
}
