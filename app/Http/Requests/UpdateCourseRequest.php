<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    /** The course page has more forms with a "name". */
    protected $errorBag = 'rename';

    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('course'));
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:255'];
    }
}
