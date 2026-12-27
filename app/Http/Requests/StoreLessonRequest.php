<?php

namespace App\Http\Requests;

use App\Models\Course;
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
            'content' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,mp4,avi,mov',
                'max:'.config('lessons.max_upload_kb'),
            ],
        ];
    }
}
