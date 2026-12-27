<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class StoreFinalProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = Course::find($this->input('course_id'));

        return $course === null || $this->user()->can('manage', $course);
    }

    public function rules(): array
    {
        return [
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:255',
            'course_id' => 'required|integer|exists:courses,id|unique:final_projects,course_id',
        ];
    }

    public function messages(): array
    {
        return ['course_id.unique' => 'This course already has a final project.'];
    }
}
