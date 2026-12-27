<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'course_id',
        'position',
        'content',
    ];

    protected static function booted(): void
    {
        // A new lesson goes to the end of its course.
        static::creating(function (Lesson $lesson) {
            $lesson->position ??= 1 + (int) static::where('course_id', $lesson->course_id)->max('position');
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_lessons');
    }

    /** What a lesson file may be: only types every browser can show. */
    public static function fileRules(): array
    {
        return ['file', 'mimes:pdf,jpg,jpeg,png,mp4,webm', 'max:'.config('lessons.max_upload_kb')];
    }

    /** How to show the file: video, image, pdf, or other for old AVI and MOV files. */
    public function kind(): string
    {
        return match ($this->extension()) {
            'mp4', 'webm' => 'video',
            'jpg', 'jpeg', 'png' => 'image',
            'pdf' => 'pdf',
            default => 'other',
        };
    }

    /** Where the file is on the private disk. */
    public function filePath(): string
    {
        return 'lessons/'.$this->content;
    }

    /** The file type, for example "mp4" or "pdf". */
    public function extension(): string
    {
        return strtolower(pathinfo($this->content, PATHINFO_EXTENSION));
    }
}
