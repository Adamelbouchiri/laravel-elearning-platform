<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;

class StoreLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = Course::find($this->input('course_id'));

        return $course === null || $this->user()->can('manage', $course);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'course_id' => 'required|integer|exists:courses,id',
            'content' => ['required', ...Lesson::fileRules()],
        ];
    }
}
