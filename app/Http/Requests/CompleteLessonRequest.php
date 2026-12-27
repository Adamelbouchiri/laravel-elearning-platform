<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;

class CompleteLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lesson = Lesson::find($this->input('lesson_id'));

        return $lesson === null || $this->user()->can('view', $lesson);
    }

    public function rules(): array
    {
        return ['lesson_id' => 'required|integer|exists:lessons,id'];
    }
}
