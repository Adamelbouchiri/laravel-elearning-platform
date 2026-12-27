<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class AnswerProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = Course::find($this->input('course_id'));

        return $course === null || $this->user()->can('answerProject', $course);
    }

    public function rules(): array
    {
        return [
            'answer' => 'required|string|max:255',
            'course_id' => 'required|integer|exists:courses,id',
        ];
    }
}
